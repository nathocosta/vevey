<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * A shelf count. `operationId` is generated when the form opens, so the same submit twice adjusts once.
 */
final readonly class CountStockData
{
    /**
     * @param  list<CountedStockItemData>  $items
     */
    public function __construct(
        public string $operationId,
        public ?string $userId,
        public array $items,
        public ?string $note = null,
    ) {}
}
