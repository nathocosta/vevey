<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * A counter (POS) sale, which takes stock out straight away without a reservation and may go below zero (ADR 5).
 */
final readonly class SellStockData
{
    /**
     * @param  list<StockItemData>  $items
     */
    public function __construct(
        public string $orderId,
        public array $items,
        public ?string $userId,
    ) {}
}
