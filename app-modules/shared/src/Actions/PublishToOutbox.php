<?php

declare(strict_types=1);

namespace Vevey\Shared\Actions;

use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;
use Vevey\Shared\Contracts\OutboxEvent;
use Vevey\Shared\Jobs\RelayOutboxJob;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Support\OutboxEventRegistry;

/**
 * Stores a domain event in the transaction of the change it announces (ADR 10): both are saved or neither is. The
 * relay is queued right after the commit; if that fails, the change stands and the scheduled relay delivers it.
 */
final readonly class PublishToOutbox
{
    public function __construct(private OutboxEventRegistry $registry) {}

    /**
     * @throws LogicException outside a transaction, or when no module registered the event
     */
    public function handle(OutboxEvent $event): void
    {
        throw_if(DB::transactionLevel() === 0, LogicException::class, sprintf('%s must be published inside the transaction of its change.', $event::class));
        throw_unless($this->registry->knows($event::class), LogicException::class, sprintf('%s is not registered in the outbox.', $event::class));

        $now = now();

        OutboxMessage::query()->create([
            'name' => $event::outboxName(),
            'version' => $event::outboxVersion(),
            'payload' => $event->toOutbox(),
            'occurred_at' => $now,
            'next_attempt_at' => $now,
        ]);

        DB::afterCommit(static function (): void {
            try {
                dispatch(new RelayOutboxJob);
            } catch (Throwable $throwable) {
                report($throwable);
            }
        });
    }
}
