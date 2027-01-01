<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;

final class StockLevelRowData extends Data
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $name,
        public int $onHand,
        public int $reserved,
        public int $available,
        public ?int $reorderPoint,
        public bool $isBelowReorderPoint,
        public bool $isNegative,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(StockLevel $level): self
    {
        $product = $level->getRelation('product');

        return new self(
            productId: $level->product_id,
            sku: $product instanceof Product ? $product->sku : '—',
            name: $product instanceof Product ? $product->name : $level->product_id,
            onHand: $level->on_hand,
            reserved: (int) $level->getAttribute('reserved'),
            available: (int) $level->getAttribute('available'),
            reorderPoint: $level->reorder_point,
            isBelowReorderPoint: $level->isBelowReorderPoint(),
            isNegative: $level->isNegative(),
            updatedAt: $level->updated_at?->toIso8601String(),
        );
    }
}
