<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Queries;

use App\Data\Support\OptionData;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Data\ProductImageData;

final readonly class ProductFormQuery
{
    /**
     * @return array{categories: list<OptionData>, attributeValues: list<OptionData>}
     */
    public function options(): array
    {
        return [
            'categories' => array_values(Category::query()->with('parent')->orderBy('name')->get()
                ->map(static fn (Category $category): OptionData => new OptionData($category->id, $category->parent instanceof Category ? "{$category->parent->name} › {$category->name}" : $category->name))
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                ->all()),
            'attributeValues' => array_values(AttributeValue::query()->with('attribute')->get()
                ->map(static fn (AttributeValue $value): OptionData => new OptionData($value->id, "{$value->attribute->name}: {$value->value}"))
                ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
                ->all()),
        ];
    }

    /**
     * @return list<ProductImageData>
     */
    public function images(Product $product): array
    {
        return array_values($product->media
            ->where('collection_name', Product::IMAGES_COLLECTION)
            ->sortBy('order_column')
            ->map(ProductImageData::fromModel(...))
            ->all());
    }
}
