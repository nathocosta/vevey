<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Data;

use Spatie\LaravelData\Data;

final class ProductDetailData extends Data
{
    /**
     * @param  array<int, string>  $imageUrls
     * @param  array<int, AttributeLineData>  $attributes
     * @param  array<int, ColorSiblingData>  $colors  this product included; empty when it comes in one color only
     */
    public function __construct(
        public string $id,
        public string $slug,
        public string $name,
        public string $sku,
        public ?string $description,
        public int $priceCents,
        public ?int $oldPriceCents,
        public array $imageUrls,
        public ?string $color,
        public ?string $colorName,
        public array $attributes,
        public array $colors,
        public int $available,
    ) {}
}
