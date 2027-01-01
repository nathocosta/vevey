<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Queries;

use App\Data\Support\OptionData;
use App\Data\Support\PageData;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Data\ProductRowData;

/**
 * The search box goes through Product::search() (ADR 9: name and description in any form, exact SKU and barcode).
 */
final readonly class ProductListQuery
{
    public function page(Request $request): PageData
    {
        $products = QueryBuilder::for(Product::query()->with(['categories', 'media']), $request)
            ->allowedFilters(
                AllowedFilter::callback('is_active', static fn (Builder $query, mixed $value) => $query->where('is_active', (bool) $value)),
                AllowedFilter::callback('category', static function (Builder $query, mixed $value): void {
                    $id = TableQuery::text($value);
                    $query->when(Str::isUuid($id), static fn (Builder $query) => $query->whereHas('categories', static fn (Builder $categories) => $categories->whereKey($id)));
                }),
                AllowedFilter::trashed(),
                // Last: it looks at what the other filters left (Product::search).
                AllowedFilter::callback('search', $this->search(...)),
            )
            ->allowedSorts('name', 'sku', AllowedSort::field('price', 'price_cents'), AllowedSort::field('promo_price', 'promo_price_cents'), 'updated_at')
            ->defaultSort('name')
            ->orderBy('id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        return PageData::of($products, ProductRowData::fromModel(...));
    }

    /**
     * @return list<OptionData>
     */
    public function categoryOptions(): array
    {
        return array_values(Category::query()->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Category $category): OptionData => new OptionData($category->id, $category->name))
            ->all());
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function search(Builder $query, mixed $value): void
    {
        $query->search(TableQuery::text($value));
    }
}
