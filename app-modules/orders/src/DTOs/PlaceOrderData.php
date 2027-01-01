<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

use Brick\Money\Money;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * An order to place, from any channel. `orderId` is a UUID generated when the checkout (or the counter screen) opens, so the
 * same submit twice places one order. Without `shipping` the customer picks the order up.
 * `expectedTotal` is the total, shipping included, on the customer's screen when they confirmed: the site must send it.
 */
final readonly class PlaceOrderData
{
    /**
     * @param  list<PlaceOrderItemData>  $items
     */
    public function __construct(
        public string $orderId,
        public OrderChannel $channel,
        public PaymentMethod $paymentMethod,
        public BuyerData $buyer,
        public array $items,
        public ?ShippingData $shipping = null,
        public ?string $sellerId = null,
        public ?Money $expectedTotal = null,
    ) {}
}
