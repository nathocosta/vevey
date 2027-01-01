<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Queries;

use Vevey\Catalog\Models\Product;
use Vevey\PanelSite\Shared\Data\ProductCardData;
use Vevey\PanelSite\Shared\Queries\ProductCards;

/**
 * A few products while the person types, the same ones the list would find (ADR 9).
 */
final readonly class ProductSuggestionsQuery
{
    private const int LIMIT = 6;

    /** One letter is in almost every name. */
    private const int MIN_LENGTH = 2;

    public function __construct(private ProductCards $cards) {}

    /**
     * @return list<ProductCardData>
     */
    public function for(string $search): array
    {
        if (mb_strlen($search) < self::MIN_LENGTH) {
            return [];
        }

        return $this->cards->from(Product::query()
            ->active()
            ->search($search)
            ->closestTo($search)
            ->with(ProductCards::RELATIONS)
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get());
    }
}
