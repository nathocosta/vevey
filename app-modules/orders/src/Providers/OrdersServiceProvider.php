<?php

declare(strict_types=1);

namespace Vevey\Orders\Providers;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;

final class OrdersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Relation::morphMap([
            'orders' => Order::class,
            'order_items' => OrderItem::class,
        ]);
    }
}
