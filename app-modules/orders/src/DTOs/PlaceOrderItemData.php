<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

/**
 * A product of the cart and how many units of it. The price is never the caller's to say: it comes from the catalog.
 */
final readonly class PlaceOrderItemData
{
    public function __construct(
        public string $productId,
        public int $quantity,
    ) {}
}
