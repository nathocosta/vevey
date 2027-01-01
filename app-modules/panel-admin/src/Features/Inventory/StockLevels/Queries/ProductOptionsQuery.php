<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Queries;

use App\Data\Support\OptionData;
use App\Support\SearchText;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;

/**
 * Products of the catalog, active or not, to choose in a receipt, a count or a filter. Any part of the SKU or name, with or
 * without accents, or the whole barcode.
 */
final readonly class ProductOptionsQuery
{
    private const int LIMIT = 20;

    /**
     * @return list<OptionData>
     */
    public function matching(string $search): array
    {
        $term = SearchText::plain($search);

        return array_values(Product::query()
            ->orderBy('name')
            ->get(['id', 'sku', 'barcode', 'name'])
            ->filter(static fn (Product $product): bool => $product->barcode === mb_trim($search) || str_contains(SearchText::plain("{$product->sku} {$product->name}"), $term))
            ->take(self::LIMIT)
            ->map($this->option(...))
            ->all());
    }

    public function find(string $productId): ?OptionData
    {
        $product = Str::isUuid($productId) ? Product::withTrashed()->find($productId) : null;

        return $product instanceof Product ? $this->option($product) : null;
    }

    private function option(Product $product): OptionData
    {
        return new OptionData($product->id, "{$product->sku} — {$product->name}");
    }
}
