<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockMovements\Queries;

use App\Data\Support\PageData;
use App\Models\User;
use App\Support\SearchText;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Inventory\StockMovements\Data\StockMovementRowData;

/**
 * The ledger, newest first.
 */
final readonly class StockMovementListQuery
{
    public function page(Request $request, User $user): PageData
    {
        $movements = QueryBuilder::for(StockMovement::query()->with(['product', 'user', 'reference']), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $pattern = SearchText::pattern(TableQuery::text($value));
                    $query->whereHas('product', static fn (Builder $product) => $product
                        ->where(static fn (Builder $product) => $product->whereLike('sku', $pattern)->orWhereLike('name', $pattern)));
                }),
                AllowedFilter::callback('product', static function (Builder $query, mixed $value): void {
                    $id = TableQuery::text($value);
                    $query->when(Str::isUuid($id), static fn (Builder $query) => $query->where('product_id', $id));
                }),
                AllowedFilter::exact('reason'),
                AllowedFilter::exact('direction'),
            )
            ->allowedSorts('created_at')
            ->defaultSort('-created_at')
            ->orderByDesc('id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        $canSeeOrders = $user->can('viewAny', Order::class);

        return PageData::of($movements, static fn (StockMovement $movement): StockMovementRowData => StockMovementRowData::fromModel($movement, $canSeeOrders));
    }
}
