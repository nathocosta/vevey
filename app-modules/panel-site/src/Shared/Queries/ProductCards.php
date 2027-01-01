<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Vevey\Catalog\Models\Product;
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
     * Stock is worked out after the query (ADR 2), so more rows than needed are read to put what is sold out last.
     *
     * @param  callable(Builder<Product>): mixed  $scope
     * @param  list<string>  $except
     * @return list<ProductCardData>
     */
    private function best(callable $scope, int $limit, array $except): array
    {
        if ($limit < 1) {
            return [];
        }

        $products = Product::query()
            ->active()
            ->whereKeyNot($except)
            ->tap($scope)
            ->with(self::RELATIONS)
            ->orderByRaw('promo_price_cents is null')
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit * 4)
            ->get();

        $cards = $this->from($products);
        usort($cards, static fn (ProductCardData $a, ProductCardData $b): int => $b->isAvailable <=> $a->isAvailable);

        return array_slice($cards, 0, $limit);
    }
}
