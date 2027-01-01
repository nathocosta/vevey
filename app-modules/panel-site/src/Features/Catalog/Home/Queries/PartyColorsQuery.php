<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Home\Queries;

use Illuminate\Database\Eloquent\Builder;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\PanelSite\Features\Catalog\Home\Data\PartyColorData;
use Vevey\PanelSite\Shared\Support\PartyColor;

/**
 * The colors there is something to sell in, the ones with more products first.
 */
final readonly class PartyColorsQuery
{
    private const int LIMIT = 8;

    /**
     * @return list<PartyColorData>
     */
    public function get(): array
    {
        $isActive = static fn (Builder $products) => $products->where('is_active', true);

        return array_values(AttributeValue::query()
            ->whereRelation('attribute', 'slug', PartyColor::ATTRIBUTE)
            ->whereHas('products', $isActive)
            ->withCount(['products' => $isActive])
            ->orderByDesc('products_count')
            ->orderBy('value')
            ->limit(self::LIMIT)
            ->get()
            ->map(PartyColorData::fromModel(...))
            ->all());
    }
}
