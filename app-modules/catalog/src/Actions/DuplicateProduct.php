<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\DuplicateProductData;
use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\Catalog\Support\ProductWriter;

/**
 * "Duplicar produto" (ADR 6): registers the next color of a product in series. The copy gets a new name, slug and SKU, no
 * barcode, and keeps the prices, categories and attribute values (people then swap the color). Images stay behind.
 */
final readonly class DuplicateProduct
{
    public function __construct(private ProductWriter $writer) {}

    /**
     * @return string the id of the copy
     *
     * @throws AlreadyInCatalog
     */
    public function handle(string $productId, DuplicateProductData $data): string
    {
        $product = Product::query()->with(['categories', 'attributeValues'])->findOrFail($productId);

        return $this->writer->save(new Product, new SaveProductData(
            name: $data->name,
            slug: $data->slug,
            sku: $data->sku,
            price: $product->price_cents,
            promoPrice: $product->promo_price_cents,
            description: $product->description,
            isActive: $product->is_active,
            categoryIds: array_values($product->categories->map(fn (Category $category): string => $category->id)->all()),
            attributeValueIds: array_values($product->attributeValues->map(fn (AttributeValue $value): string => $value->id)->all()),
        ))->id;
    }
}
