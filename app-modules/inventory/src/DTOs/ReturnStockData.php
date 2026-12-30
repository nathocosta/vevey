<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * Stock coming back. The caller decides what the return is and gives its reference (a morph alias and an id): the
 * same reference twice for a product is taken as a repeat (issue #8).
 */
final readonly class ReturnStockData
{
    /**
     * @param  list<StockItemData>  $items
     */
    public function __construct(
        public string $referenceType,
        public string $referenceId,
        public array $items,
        public ?string $userId,
        public ?string $note = null,
    ) {}
}
