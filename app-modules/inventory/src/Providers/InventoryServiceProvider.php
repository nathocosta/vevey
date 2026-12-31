<?php

declare(strict_types=1);

namespace Vevey\Inventory\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\Inventory\Jobs\ReconcileStockLevels;
use Vevey\Inventory\Jobs\ReleaseExpiredReservations;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Shared\Support\OutboxEventRegistry;

final class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Relation::morphMap([
            'stock_operations' => StockOperation::class,
            'stock_movements' => StockMovement::class,
            'stock_levels' => StockLevel::class,
            'stock_reservations' => StockReservation::class,
        ]);
    }

    public function boot(): void
    {
        $this->callAfterResolving(OutboxEventRegistry::class, static function (OutboxEventRegistry $registry): void {
            $registry->register(StockBelowReorderPoint::class, StockWentNegative::class);
        });

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->job(ReleaseExpiredReservations::class)->everyMinute()->withoutOverlapping()->onOneServer();
            $schedule->job(ReconcileStockLevels::class)->dailyAt('03:00')->onOneServer();
        });
    }
}
