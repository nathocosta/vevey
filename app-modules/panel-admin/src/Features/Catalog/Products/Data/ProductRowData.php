<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Data;

use App\Models\Media;
use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;

final class ProductRowData extends Data
{
    /**
     * @param  array<int, string>  $categories
     */
    public function __construct(
        public string $id,
        public string $sku,
        public string $name,
        public string $slug,
        public ?string $barcode,
        public int $priceCents,
        public ?int $promoPriceCents,
        public array $categories,
        public bool $isActive,
        public bool $isDeleted,
        public ?string $thumbnailUrl,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(Product $product): self
    {
        $image = $product->getFirstMedia(Product::IMAGES_COLLECTION);

        return new self(
            id: $product->id,
            sku: $product->sku,
            name: $product->name,
            slug: $product->slug,
            barcode: $product->barcode,
            priceCents: $product->price_cents->getMinorAmount()->toInt(),
            promoPriceCents: $product->promo_price_cents?->getMinorAmount()->toInt(),
            categories: array_values($product->categories->pluck('name')->sort()->all()),
            isActive: $product->is_active,
            isDeleted: $product->trashed(),
            thumbnailUrl: $image instanceof Media ? ProductImageData::fromModel($image)->url : null,
            updatedAt: $product->updated_at?->toIso8601String(),
        );
    }
}
