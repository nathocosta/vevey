<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * How much of a product there is right now: on the shelf, held by reservations that have not expired, and free to
 * sell online. `available` may be negative after a counter sale (ADR 5).
 */
final readonly class StockAvailabilityData
{
    public function __construct(
        public string $productId,
        public int $onHand,
        public int $reserved,
        public int $available,
    ) {}
}
