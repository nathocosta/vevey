<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * What was counted on the shelf for one product, not the difference: the system works the difference out.
 */
final readonly class CountedStockItemData
{
    public function __construct(
        public string $productId,
        public int $countedQuantity,
        public ?string $note = null,
    ) {}
}
