<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Queries;

use App\Data\Support\OptionData;
use App\Data\Support\PageData;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\PanelSite\Features\Catalog\Products\Data\FacetData;
use Vevey\PanelSite\Shared\Data\ProductCardData;
use Vevey\PanelSite\Shared\Data\StoreCategoryData;
use Vevey\PanelSite\Shared\Queries\ProductCards;

/**
 * The store's list: search (ADR 9), one category and the attributes, where values of the same attribute add up and different
 * attributes narrow (ADR 6).
 */
final readonly class ProductListQuery
{
    private const int PER_PAGE = 24;

    public function __construct(private ProductCards $cards) {}

    public function page(Request $request): PageData
    {
        /** @var LengthAwarePaginator<int, Product> $products */
        $products = QueryBuilder::for(Product::query()->active()->with(ProductCards::RELATIONS), $request)
            ->allowedFilters(
                AllowedFilter::callback('category', $this->inCategory(...)),
                AllowedFilter::callback('attributes', $this->withAttributes(...)),
                // Last: it looks at what the other filters left (Product::search).
                AllowedFilter::callback('search', $this->search(...)),
            )
            ->allowedSorts('name', AllowedSort::callback('price', static fn (Builder $query, bool $descending) => $query
                ->orderByRaw('coalesce(promo_price_cents, price_cents) ' . ($descending ? 'desc' : 'asc'))))
            ->defaultSort('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE, page: TableQuery::page($request->query()));

        $cards = [];
        foreach ($this->cards->from($products->getCollection()) as $card) {
            $cards[$card->id] = $card;
        }

        return PageData::of($products, static fn (Product $product): ProductCardData => $cards[$product->id]);
    }

    public function category(Request $request): ?StoreCategoryData
    {
        $filters = $request->query('filter');
        $slug = is_array($filters) ? TableQuery::text($filters['category'] ?? null) : '';
        $category = $slug === '' ? null : Category::query()->where('is_active', true)->where('slug', $slug)->first();

        return $category instanceof Category ? StoreCategoryData::fromModel($category) : null;
    }

    /**
     * Only what leads to some product on sale, in the category on the screen.
     *
     * @return list<FacetData>
     */
    public function facets(?StoreCategoryData $category): array
    {
        $onSale = function (Builder $products) use ($category): void {
            $products->where('is_active', true);

            if ($category instanceof StoreCategoryData) {
                $this->inCategory($products, $category->slug);
            }
        };

        return array_values(Attribute::query()
            ->whereHas('values.products', $onSale)
            ->with(['values' => static fn ($values) => $values->whereHas('products', $onSale)->orderBy('value')])
            ->orderBy('name')
            ->get()
            ->map(static fn (Attribute $attribute): FacetData => new FacetData(
                $attribute->slug,
                $attribute->name,
                array_values($attribute->values->map(static fn (AttributeValue $value): OptionData => new OptionData("{$attribute->slug}:{$value->slug}", $value->value))->all()),
            ))
            ->all());
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function search(Builder $query, mixed $value): void
    {
        $query->search(TableQuery::text($value));
    }

    /**
     * A category with subcategories shows what is in them too.
     *
     * @param  Builder<Product>  $query
     */
    private function inCategory(Builder $query, mixed $value): void
    {
        $slug = TableQuery::text($value);
        $query->whereHas('categories', static fn (Builder $categories) => $categories
            ->where('is_active', true)
            ->where(static fn (Builder $match) => $match->where('slug', $slug)->orWhereRelation('parent', 'slug', $slug)));
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function withAttributes(Builder $query, mixed $value): void
    {
        $chosen = [];
        foreach (explode(',', TableQuery::text($value)) as $pair) {
            if (str_contains($pair, ':')) {
                $chosen[Str::before($pair, ':')][] = Str::after($pair, ':');
            }
        }

        foreach ($chosen as $attribute => $values) {
            $query->whereHas('attributeValues', static fn (Builder $match) => $match
                ->whereIn('slug', $values)
                ->whereRelation('attribute', 'slug', $attribute));
        }
    }
}
