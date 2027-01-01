<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Illuminate\Database\Eloquent\Builder;
use Vevey\Orders\Models\Order;

/**
 * The orders of the signed in customer. Every other order does not exist for them.
 */
final readonly class CustomerOrders
{
    /**
     * @return Builder<Order>
     */
    public function query(): Builder
    {
        return Order::query()->where('customer_id', CurrentCustomer::getOrFail()->id);
    }

    public function has(string $orderId): bool
    {
        return $this->query()->whereKey($orderId)->exists();
    }
}
