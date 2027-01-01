<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Queries;

use App\Support\SearchText;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Data\ProductForSaleData;

final readonly class ProductsForSaleQuery
{
    private const int LIMIT = 20;

    /**
     * Any part of the SKU or name, with or without accents, or the whole barcode (a scanner types it). Not
     * Product::search(): the counter also types part of a SKU, and a mistyped one must not find another product.
     *
     * @return list<ProductForSaleData>
     */
    public function matching(string $search): array
    {
        $term = SearchText::plain($search);

        return array_values(Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'sku', 'barcode', 'name', 'price_cents', 'promo_price_cents'])
            ->filter(fn (Product $product): bool => $product->barcode === mb_trim($search) || str_contains(SearchText::plain("{$product->sku} {$product->name}"), $term))
            ->take(self::LIMIT)
            ->map(ProductForSaleData::fromModel(...))
            ->all());
    }
}
