<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use App\Support\DomainText;
use Illuminate\Support\Facades\DB;
use Vevey\Orders\DTOs\OrderData;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderStatusKind;
use Vevey\Orders\Exceptions\FulfillmentStepRefused;
use Vevey\Orders\Models\Order;

/**
 * The only place an order walks through separation and delivery after it is placed (ADR 4): one step forward,
 * for an order that is paid and whose stock left. The caller says where the order should arrive, so a double click
 * takes one step, not two. Whether the person may do it (`update_orders`) is checked by the caller.
 */
final class MoveOrderFulfillment
{
    /**
     * @throws FulfillmentStepRefused when the order cannot take this step now
     */
    public function handle(string $orderId, FulfillmentStatus $to, ?string $userId, ?string $trackingCode = null): OrderData
    {
        return DB::transaction(function () use ($orderId, $to, $userId, $trackingCode): OrderData {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $from = $order->fulfillment_status;

            if ($from === $to) {
                return OrderData::fromModel($order);
            }

            throw_if($order->nextFulfillmentStatus() !== $to, FulfillmentStepRefused::class, $orderId, $from, $to);

            $order->fulfillment_status = $to;

            if ($to->isShipped()) {
                $order->shipped_at = now();
                $order->tracking_code = DomainText::optional('tracking_code', $trackingCode);
            }

            if ($to->isDelivered()) {
                $order->delivered_at = now();
            }

            $order->save();
            $order->recordStatus(OrderStatusKind::Fulfillment, $from->value, $to->value, $userId);

            return OrderData::fromModel($order);
        });
    }
}
