<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Queries;

use App\Data\Support\PageData;
use App\Support\SearchText;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Data\StockLevelRowData;

/**
 * Reserved and available come from StockAvailability, the same answer the site and the reservations get (ADR 2).
 */
final readonly class StockLevelListQuery
{
    public function __construct(private StockAvailability $availability) {}

    public function page(Request $request): PageData
    {
        $levels = QueryBuilder::for($this->availability->withAvailable(StockLevel::query()->with('product')), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $pattern = SearchText::pattern(TableQuery::text($value));
                    $query->whereHas('product', static fn (Builder $product) => $product
                        ->where(static fn (Builder $product) => $product->whereLike('sku', $pattern)->orWhereLike('name', $pattern)));
                }),
                AllowedFilter::callback('below_reorder_point', $this->belowReorderPoint(...)),
                AllowedFilter::callback('negative', $this->negative(...)),
            )
            ->allowedSorts('on_hand', 'reserved', 'available', 'reorder_point')
            ->defaultSort('available')
            ->orderBy('product_id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        return PageData::of($levels, StockLevelRowData::fromModel(...));
    }

    /**
     * @param  Builder<StockLevel>  $query
     */
    private function belowReorderPoint(Builder $query): void
    {
        $query->belowReorderPoint();
    }

    /**
     * @param  Builder<StockLevel>  $query
     */
    private function negative(Builder $query): void
    {
        $query->negative();
    }
}
