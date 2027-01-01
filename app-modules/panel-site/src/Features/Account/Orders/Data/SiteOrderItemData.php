<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Data;

use Spatie\LaravelData\Data;
use Vevey\Orders\Models\OrderItem;
use Vevey\PanelSite\Shared\Support\PartyColor;

/**
 * A line as it was sold (ADR 3), never as the product is today. Only `slug` is of today: where to see the product, or null
 * when it left the store.
 */
final class SiteOrderItemData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $imageUrl,
        public ?string $color,
        public int $quantity,
        public int $unitPriceCents,
        public int $totalCents,
        public ?string $slug,
    ) {}

    public static function fromModel(OrderItem $item, ?string $slug = null): self
    {
        $imageUrl = $item->product_snapshot['thumbnail_url'] ?? null;

        return new self(
            id: $item->id,
            name: $item->name,
            imageUrl: is_string($imageUrl) ? $imageUrl : null,
            color: PartyColor::ofSnapshot($item->product_snapshot),
            quantity: $item->quantity,
            unitPriceCents: $item->unit_price_cents->getMinorAmount()->toInt(),
            totalCents: $item->total_cents->getMinorAmount()->toInt(),
            slug: $slug,
        );
    }
}
