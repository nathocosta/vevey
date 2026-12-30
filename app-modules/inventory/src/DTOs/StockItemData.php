<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * A product and how many units of it go in or out (always positive; the Action gives the sign).
 */
final readonly class StockItemData
{
    public function __construct(
        public string $productId,
        public int $quantity,
    ) {}
}
