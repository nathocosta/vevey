<?php

declare(strict_types=1);

namespace Vevey\Shared\Actions;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\CurrentOutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;

/**
 * Delivers the due messages to their listeners, at least once (ADR 10). The attempt is saved first; then each
 * message has its own transaction, which also marks it as delivered. SKIP LOCKED keeps two relays off the same one. Each listener has a savepoint: one
 * failing neither stops nor undoes the others, but the message stays pending and all of them run again later. So a
 * listener must be idempotent, and one that talks to the outside must be queued. None may wait for the commit, or its
 * failure would come after the message was marked as delivered. There is no order guarantee.
 */
final readonly class RelayOutboxMessages
{
    /**
     * Messages in one run, so a long backlog does not hold a worker; the next minute goes on from there.
     */
    public const int BATCH = 500;

    /**
     * Minutes until the next attempt, by how many came before. The last one repeats: the relay never gives up.
     */
    public const array BACKOFF_MINUTES = [1, 2, 5, 15, 30, 60];

    public function __construct(
        private OutboxEventRegistry $registry,
        private Dispatcher $events,
    ) {}

    /**
     * Returns how many messages were delivered.
     */
    public function handle(): int
    {
        $delivered = 0;

        for ($i = 0; $i < self::BATCH; ++$i) {
            $isDelivered = $this->relayNext();

            if ($isDelivered === null) {
                break;
            }

            $delivered += (int) $isDelivered;
        }

        return $delivered;
    }

    /**
     * Whether the next due message was delivered; null when there is none.
     */
    private function relayNext(): ?bool
    {
        $message = $this->claimNext();

        if (! $message instanceof OutboxMessage) {
            return null;
        }

        try {
            return DB::transaction(fn (): bool => $this->deliverClaimed($message->id));
        } catch (Throwable $throwable) {
            /*
             * The whole delivery was lost, the listeners' work included. The message is already postponed, so it does
             * not hold back the others.
             */
            report($throwable);
            OutboxMessage::query()->pending()->whereKey($message->id)->update(['last_error' => $this->describe($throwable)]);

            return false;
        }
    }

    /**
     * Counts the attempt and postpones the message before delivering it, in a transaction of its own: if the delivery
     * kills the process (memory, timeout), the message is not the first in line again and the others go on.
     */
    private function claimNext(): ?OutboxMessage
    {
        return DB::transaction(static function (): ?OutboxMessage {
            $message = OutboxMessage::query()
                ->due()
                ->oldest('next_attempt_at')
                ->orderBy('id')
                ->lock('for update skip locked')
                ->first();

            $message?->update([
                'attempts' => $message->attempts + 1,
                'next_attempt_at' => now()->addMinutes(self::BACKOFF_MINUTES[min($message->attempts, count(self::BACKOFF_MINUTES) - 1)]),
            ]);

            return $message;
        });
    }

    /**
     * Delivers under a lock, so a delivery longer than the wait is not repeated by another relay meanwhile.
     */
    private function deliverClaimed(string $messageId): bool
    {
        $message = OutboxMessage::query()->pending()->whereKey($messageId)->lock('for update skip locked')->first();

        if ($message === null) {
            return false;
        }

        $errors = $this->deliver($message);

        $message->update($errors === []
            ? ['published_at' => now(), 'last_error' => null]
            : ['last_error' => implode("\n", $errors)]);

        return $errors === [];
    }

    /**
     * Calls every listener, whatever happens to the others.
     *
     * @return list<string> what went wrong
     */
    private function deliver(OutboxMessage $message): array
    {
        try {
            $event = $this->registry->restore($message);
        } catch (Throwable $throwable) {
            report($throwable);

            return [$this->describe($throwable)];
        }

        $errors = [];

        CurrentOutboxMessage::during($message->id, function () use ($event, &$errors): void {
            foreach ($this->listenersOf($event) as $listener) {
                try {
                    DB::transaction(static function () use ($listener, $event): void {
                        $listener($event::class, [$event]);

                        /*
                         * A failed query that the listener caught leaves the Postgres transaction aborted, and Laravel
                         * does not know. This fails then, inside the savepoint, and spares the other listeners.
                         */
                        DB::select('select 1');
                    });
                } catch (Throwable $exception) {
                    report($exception);
                    $errors[] = $this->describe($exception);
                }
            }
        });

        return $errors;
    }

    /**
     * @return array<int, callable(string, list<OutboxEvent>): mixed>
     */
    private function listenersOf(OutboxEvent $event): array
    {
        return $this->events->getListeners($event::class);
    }

    /**
     * Only the class and the code: the message may carry personal data (a failed query brings its values) and goes to
     * the log. Always text that Postgres accepts, or saving the failure would fail too and stop the relay.
     */
    private function describe(Throwable $exception): string
    {
        $description = sprintf('%s (code %s)', $exception::class, $exception->getCode());

        return Str::limit(str_replace("\0", '', mb_scrub($description, 'UTF-8')), 1000);
    }
}
