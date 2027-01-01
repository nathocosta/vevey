<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Queries;

use App\Data\Support\PageData;
use App\Support\SearchText;
use App\Support\TableQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Data\OrderRowData;

/**
 * Newest first, with the two statuses side by side (ADR 4).
 */
final readonly class OrderListQuery
{
    public function page(Request $request): PageData
    {
        $orders = QueryBuilder::for(Order::query(), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $pattern = SearchText::pattern(TableQuery::text($value));
                    $query->whereAny(['number', 'customer_name', 'customer_email', 'customer_phone'], DB::getDriverName() === 'pgsql' ? 'ilike' : 'like', $pattern);
                }),
                AllowedFilter::exact('payment_status'),
                AllowedFilter::exact('fulfillment_status'),
                AllowedFilter::exact('channel'),
                AllowedFilter::exact('delivery_method'),
                AllowedFilter::callback('waiting_for_stock_decision', $this->waitingForStockDecision(...)),
            )
            ->allowedSorts(AllowedSort::field('created_at'), AllowedSort::field('total', 'total_cents'))
            ->defaultSort('-created_at')
            ->orderByDesc('id')
            ->paginate(TableQuery::perPage($request->query()), page: TableQuery::page($request->query()));

        return PageData::of($orders, OrderRowData::fromModel(...));
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function waitingForStockDecision(Builder $query): void
    {
        $query->waitingForStockDecision();
    }
}
