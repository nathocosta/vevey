<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Vevey\Inventory\Jobs\ReconcileStockLevels;
use Vevey\Inventory\Jobs\ReleaseExpiredReservations;

/**
 * The scheduled event that runs the given job, if any.
 */
function scheduledJob(string $job): ?Event
{
    return collect(resolve(Schedule::class)->events())
        ->first(fn (Event $event): bool => $event instanceof CallbackEvent && $event->description === $job);
}

/*
 * Reservations expire lazily, so the job only tidies up; the reconciliation only alerts. Both must still be scheduled.
 */
test('the scheduler releases expired reservations every minute and reconciles the balances daily, on one server', function (): void {
    $release = scheduledJob(ReleaseExpiredReservations::class);
    $reconcile = scheduledJob(ReconcileStockLevels::class);

    expect($release?->expression)->toBe('* * * * *')
        ->and($release?->withoutOverlapping)->toBeTrue()
        ->and($release?->onOneServer)->toBeTrue();
    expect($reconcile?->expression)->toBe('0 3 * * *')
        ->and($reconcile?->onOneServer)->toBeTrue();
});
