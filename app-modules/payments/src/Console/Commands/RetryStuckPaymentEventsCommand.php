<?php

declare(strict_types=1);

namespace Vevey\Payments\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Vevey\Payments\Jobs\ProcessPaymentEventJob;
use Vevey\Payments\Models\PaymentEvent;

/**
 * Queues again the webhooks stored but not processed after a while (decided 2026-12-20): the worker was down or the
 * provider could not be reached through all the job's tries. Processing is idempotent, so a duplicate is harmless.
 * Only for a few hours: an error that lasts longer is permanent (a charge of another provider, a fake one gone from the
 * cache), and retrying it forever would only fill the failed jobs. Those are logged as an error once each, in the
 * first day after they are given up; the overdue sweep still asks the provider about the charges themselves.
 */
final class RetryStuckPaymentEventsCommand extends Command
{
    public const int STUCK_AFTER_MINUTES = 10;

    public const int GIVE_UP_AFTER_HOURS = 2;

    protected $signature = 'payments:retry-stuck-events';

    protected $description = 'Queue again the payment webhooks that were stored but never processed';

    public function handle(): int
    {
        $count = 0;

        PaymentEvent::query()
            ->stuck(now()->subMinutes(self::STUCK_AFTER_MINUTES), now()->subHours(self::GIVE_UP_AFTER_HOURS))
            ->select('id')
            ->chunkById(100, function ($events) use (&$count): void {
                foreach ($events as $event) {
                    dispatch(new ProcessPaymentEventJob($event->id));
                    ++$count;
                }
            });

        $abandoned = PaymentEvent::query()
            ->stuck(now()->subHours(self::GIVE_UP_AFTER_HOURS), now()->subHours(self::GIVE_UP_AFTER_HOURS)->subDay())
            ->pluck('id')
            ->filter(fn (string $id): bool => Cache::add("payments:event-abandoned:{$id}", true, now()->addDays(2)))
            ->values();

        if ($abandoned->isNotEmpty()) {
            Log::error('Payment webhooks left unprocessed after the retries.', ['payment_event_ids' => $abandoned->all()]);
        }

        $this->info("{$count} evento(s) de pagamento reenfileirado(s).");

        return self::SUCCESS;
    }
}
