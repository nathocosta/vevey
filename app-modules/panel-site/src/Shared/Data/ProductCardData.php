<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;
use Vevey\PanelSite\Shared\Support\PartyColor;
use Vevey\PanelSite\Shared\Support\ProductImage;

final class ProductCardData extends Data
{
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public int $priceCents,
        public ?int $oldPriceCents,
        public ?string $imageUrl,
        public ?string $color,
        public bool $isAvailable,
    ) {}

    public static function fromModel(Product $product, int $available): self
    {
        return new self(
            id: $product->id,
            slug: $product->slug,
            name: $product->name,
            priceCents: $product->sale_price->getMinorAmount()->toInt(),
            oldPriceCents: $product->promo_price_cents === null ? null : $product->price_cents->getMinorAmount()->toInt(),
            imageUrl: ProductImage::thumb($product),
            color: PartyColor::of($product)?->slug,
            isAvailable: $available > 0,
        );
    }
}
