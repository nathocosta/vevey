<?php

declare(strict_types=1);

namespace Vevey\Shared\Console\Commands;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Shared\Actions\RelayOutboxMessages;
use Vevey\Shared\Events\OutboxStalled;
use Vevey\Shared\Models\OutboxMessage;

/**
 * The scheduled relay, the guarantee behind the job queued after each commit: it runs in the scheduler, without the
 * queue. First it warns when the oldest pending message is late, at most once an hour while that lasts; a
 * warning that failed is tried again in the next minute. It comes first because a delivery may kill the process.
 */
final class RelayOutboxCommand extends Command
{
    public const int STALLED_AFTER_MINUTES = 10;

    private const string WARNING_LOCK = 'outbox:stalled-warning';

    protected $signature = 'outbox:relay';

    protected $description = 'Deliver the pending domain events of the outbox and warn when one is late';

    public function handle(RelayOutboxMessages $relay): int
    {
        try {
            $this->warnWhenStalled();
        } finally {
            $delivered = $relay->handle();
        }

        $this->info("{$delivered} evento(s) entregue(s).");

        return self::SUCCESS;
    }

    private function warnWhenStalled(): void
    {
        $oldest = OutboxMessage::query()->pending()->oldest('occurred_at')->first();

        if ($oldest === null || $oldest->occurred_at->isAfter(now()->subMinutes(self::STALLED_AFTER_MINUTES))) {
            Cache::forget(self::WARNING_LOCK);

            return;
        }

        if (! Cache::add(self::WARNING_LOCK, true, now()->addHour())) {
            return;
        }

        $pending = OutboxMessage::query()->pending()->count();

        Log::error('Domain events are stuck in the outbox.', [
            'pending' => $pending,
            'oldest_message_id' => $oldest->id,
            'oldest_name' => $oldest->name,
            'oldest_occurred_at' => $oldest->occurred_at->toIso8601String(),
            'last_error' => $oldest->last_error,
        ]);

        try {
            event(new OutboxStalled($pending, CarbonImmutable::instance($oldest->occurred_at)));
        } catch (Throwable $throwable) {
            Cache::forget(self::WARNING_LOCK);

            throw $throwable;
        }
    }
}
