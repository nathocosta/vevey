<?php

declare(strict_types=1);

namespace Vevey\Orders\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Vevey\Orders\Console\Commands\CancelUnpaidOrdersCommand;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Shared\Support\OutboxEventRegistry;

final class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Relation::morphMap([
            'orders' => Order::class,
            'order_items' => OrderItem::class,
            'order_status_histories' => OrderStatusHistory::class,
        ]);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(CancelUnpaidOrdersCommand::class)->everyMinute()->withoutOverlapping(10)->onOneServer();
        });

        $this->callAfterResolving(OutboxEventRegistry::class, static function (OutboxEventRegistry $registry): void {
            $registry->register(OrderPaidWithoutStock::class);
        });
    }
}
