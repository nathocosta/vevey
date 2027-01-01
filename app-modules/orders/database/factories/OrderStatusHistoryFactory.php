<?php

declare(strict_types=1);

namespace Vevey\Orders\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderStatusKind;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderStatusHistory;

/**
 * The first line of an order's history: created, waiting to be prepared.
 *
 * @extends Factory<OrderStatusHistory>
 */
final class OrderStatusHistoryFactory extends Factory
{
    protected $model = OrderStatusHistory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'kind' => OrderStatusKind::Fulfillment,
            'from_status' => null,
            'to_status' => FulfillmentStatus::Pending->value,
            'user_id' => null,
            'note' => null,
        ];
    }
}
