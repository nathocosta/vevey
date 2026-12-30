<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * A product an order asked for more of than is available (never below zero, even when the balance is negative).
 */
final readonly class StockShortageData
{
    public function __construct(
        public string $productId,
        public int $requested,
        public int $available,
    ) {}
}
