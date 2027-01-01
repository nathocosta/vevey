<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\PanelSite\Shared\Data\ProductCardData;
use Vevey\PanelSite\Shared\Support\PartyColor;

/**
 * Products as the store shows them in a grid, with what is in stock now.
 */
final readonly class ProductCards
{
    public const array RELATIONS = ['attributeValues.attribute', 'media'];

    public function __construct(private StockAvailability $stock) {}

    /**
     * @param  Collection<int, Product>  $products  with RELATIONS loaded
     * @return list<ProductCardData>
     */
    public function from(Collection $products): array
    {
        $stock = $this->stock->forProducts(array_values($products->map(static fn (Product $product): string => $product->id)->all()));

        return array_values($products
            ->map(static fn (Product $product): ProductCardData => ProductCardData::fromModel($product, $stock[$product->id]->available))
            ->all());
    }

    /**
     * What goes with a party of this color: the things in the color and then the sweets, which have none. In each group what
     * is in stock comes first, then what is on promotion.
     *
     * @param  list<string>  $except  product ids
     * @return list<ProductCardData>
     */
    public function forParty(string $color, int $limit, array $except = []): array
    {
        $inColor = $this->best(static fn (Builder $query) => $query->whereHas('attributeValues', static fn (Builder $values) => $values
            ->where('slug', $color)
            ->whereRelation('attribute', 'slug', PartyColor::ATTRIBUTE)), $limit, $except);

        return [...$inColor, ...$this->withoutColor($limit - count($inColor), $except)];
    }

    /**
     * @param  list<string>  $except  product ids
     * @return list<ProductCardData>
     */
    public function withoutColor(int $limit, array $except = []): array
    {
        return $this->best(static fn (Builder $query) => $query->whereDoesntHave('attributeValues', static fn (Builder $values) => $values
            ->whereRelation('attribute', 'slug', PartyColor::ATTRIBUTE)), $limit, $except);
    }

    /**
     * What is in stock, and only when that does not fill the places, what is sold out.
     *
     * @param  callable(Builder<Product>): mixed  $scope
     * @param  list<string>  $except
     * @return list<ProductCardData>
     */
    private function best(callable $scope, int $limit, array $except): array
    {
        $cards = [];

        foreach ([true, false] as $inStock) {
            $missing = $limit - count($cards);

            if ($missing < 1) {
                break;
            }

            $cards = [...$cards, ...$this->from(Product::query()
                ->active()
                ->whereKeyNot($except)
                ->whereIn('id', $this->idsInStock(), not: ! $inStock)
                ->tap($scope)
                ->with(self::RELATIONS)
                ->orderByRaw('promo_price_cents is null')
                ->orderBy('name')
                ->orderBy('id')
                ->limit($missing)
                ->get())];
        }

        return $cards;
    }

    private function idsInStock(): QueryBuilder
    {
        return DB::query()
            ->fromSub($this->stock->withAvailable(StockLevel::query()), 'levels')
            ->where('available', '>', 0)
            ->select('product_id');
    }
}
