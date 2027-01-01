<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

use Brick\Money\Money;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;

/**
 * An order as its caller sees it: the number to show, where it stands and what it costs.
 */
final readonly class OrderData
{
    public function __construct(
        public string $id,
        public string $number,
        public OrderChannel $channel,
        public OrderPaymentStatus $paymentStatus,
        public FulfillmentStatus $fulfillmentStatus,
        public DeliveryMethod $deliveryMethod,
        public Money $subtotal,
        public Money $discount,
        public Money $shipping,
        public Money $total,
    ) {}

    public static function fromModel(Order $order): self
    {
        return new self(
            id: $order->id,
            number: $order->number,
            channel: $order->channel,
            paymentStatus: $order->payment_status,
            fulfillmentStatus: $order->fulfillment_status,
            deliveryMethod: $order->delivery_method,
            subtotal: $order->subtotal_cents,
            discount: $order->discount_cents,
            shipping: $order->shipping_cents,
            total: $order->total_cents,
        );
    }
}
