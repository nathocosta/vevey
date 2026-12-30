<?php

declare(strict_types=1);

namespace Vevey\Inventory\Support;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockReservation;

/**
 * The one place that answers how much of a product is reserved and available (ADR 2, decided 2026-12-20). What is
 * reserved depends on the clock (a reservation stops counting the moment it expires), so it is worked out when it is
 * read, from the reservations still holding stock, never stored: nothing depends on the scheduler running.
 * The panel, the site, orders and the inventory's own Actions all call it; a test fails if another query does the
 * same sum. `$at` defaults to the application clock, the same clock that wrote `expires_at`.
 */
final class StockAvailability
{
    /**
     * Availability of each product, keyed by product id in the order asked. A product that never had stock is zero.
     *
     * @param  list<string>  $productIds
     * @return array<string, StockAvailabilityData>
     */
    public function forProducts(array $productIds, ?CarbonInterface $at = null): array
    {
        $rows = $this->withAvailable(StockLevel::query()->whereKey(array_map(StockLedger::normalizeId(...), $productIds)), $at)
            ->toBase()
            ->get()
            ->keyBy('product_id');

        $availability = [];
        foreach ($productIds as $productId) {
            $row = $rows->get(StockLedger::normalizeId($productId));
            $availability[$productId] = new StockAvailabilityData(
                productId: StockLedger::normalizeId($productId),
                onHand: (int) ($row->on_hand ?? 0),
                reserved: (int) ($row->reserved ?? 0),
                available: (int) ($row->available ?? 0),
            );
        }

        return $availability;
    }

    /**
     * Adds `reserved` and `available` to a query of balances, for lists that page, sort or filter by them (the panel).
     * One SQL statement, so on hand and the reservations are read at the same moment.
     *
     * @param  Builder<StockLevel>  $levels
     * @return Builder<StockLevel>
     */
    public function withAvailable(Builder $levels, ?CarbonInterface $at = null): Builder
    {
        $at ??= now();

        if ($levels->getQuery()->columns === null) {
            $levels->select('stock_levels.*');
        }

        return $levels
            ->withCasts(['reserved' => 'integer', 'available' => 'integer'])
            ->selectSub($this->holding('coalesce(sum(stock_reservations.qty), 0)', $at), 'reserved')
            ->selectSub($this->holding('stock_levels.on_hand - coalesce(sum(stock_reservations.qty), 0)', $at), 'available');
    }

    /**
     * The reservations of the outer balance's product still holding stock at `$at`, reduced to one value.
     *
     * @param  literal-string  $aggregate
     */
    private function holding(string $aggregate, CarbonInterface $at): QueryBuilder
    {
        return StockReservation::query()
            ->holding($at)
            ->whereColumn('stock_reservations.product_id', 'stock_levels.product_id')
            ->toBase()
            ->selectRaw($aggregate);
    }
}
