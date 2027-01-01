<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;

final class ProductFormData extends Data
{
    /**
     * @param  array<int, string>  $categoryIds
     * @param  array<int, string>  $attributeValueIds
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public string $sku,
        public ?string $barcode,
        public ?string $description,
        public bool $isActive,
        public int $priceCents,
        public ?int $promoPriceCents,
        public array $categoryIds,
        public array $attributeValueIds,
        public bool $isDeleted,
    ) {}

    public static function fromModel(Product $product): self
    {
        return new self(
            id: $product->id,
            name: $product->name,
            slug: $product->slug,
            sku: $product->sku,
            barcode: $product->barcode,
            description: $product->description,
            isActive: $product->is_active,
            priceCents: $product->price_cents->getMinorAmount()->toInt(),
            promoPriceCents: $product->promo_price_cents?->getMinorAmount()->toInt(),
            categoryIds: array_values($product->categories->modelKeys()),
            attributeValueIds: array_values($product->attributeValues->modelKeys()),
            isDeleted: $product->trashed(),
        );
    }
}
