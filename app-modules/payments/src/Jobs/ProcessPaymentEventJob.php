<?php

declare(strict_types=1);

namespace Vevey\Payments\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Vevey\Payments\Actions\ProcessPaymentEvent;

/**
 * Processes a stored webhook on the queue, so the webhook answers the provider at once (decided 2026-12-20). Retried
 * with back-off while the provider cannot be reached, and put back for later while its charge is not committed yet;
 * past its time, the stuck-events sweep picks it up again. One job per event at a time: while it is alive, the sweep
 * queueing the same event again adds nothing.
 */
final class ProcessPaymentEventJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $paymentEventId) {}

    public function uniqueId(): string
    {
        return $this->paymentEventId;
    }

    /**
     * As long as the job may live; if its worker dies, the sweep queues the event again once this passes.
     */
    public function uniqueFor(): int
    {
        return (ProcessPaymentEvent::GIVE_UP_AFTER_MINUTES + 10) * 60;
    }

    /**
     * Retried by time, not by a count of tries: waiting for a charge not committed yet puts the job back many times
     * within the hour, and each would use up a try. Past this the stuck-events sweep takes over.
     */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes(ProcessPaymentEvent::GIVE_UP_AFTER_MINUTES + 10);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function handle(ProcessPaymentEvent $process): void
    {
        if (! $process->handle($this->paymentEventId)) {
            $this->release(30);
        }
    }
}
