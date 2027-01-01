<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Data;

use Spatie\LaravelData\Data;
use Vevey\Orders\Models\OrderItem;

final class OrderItemData extends Data
{
    public function __construct(
        public string $id,
        public string $sku,
        public string $name,
        public int $quantity,
        public int $unitPriceCents,
        public int $totalCents,
    ) {}

    public static function fromModel(OrderItem $item): self
    {
        return new self(
            id: $item->id,
            sku: $item->sku,
            name: $item->name,
            quantity: $item->quantity,
            unitPriceCents: $item->unit_price_cents->getMinorAmount()->toInt(),
            totalCents: $item->total_cents->getMinorAmount()->toInt(),
        );
    }
}
