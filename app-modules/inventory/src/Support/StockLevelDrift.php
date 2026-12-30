<?php

declare(strict_types=1);

namespace Vevey\Inventory\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;

/**
 * Compares the cached `on_hand` with the sum of the ledger, the only value of a balance that is cached (reserved and
 * available are read through StockAvailability). Used by the daily reconciliation, which only reports, and by
 * `stock:rebuild`, which fixes on purpose.
 */
final readonly class StockLevelDrift
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @return list<array{product_id: string, on_hand: int, ledger_on_hand: int}>
     */
    public function find(?string $productId = null): array
    {
        $drifts = [];

        StockLevel::query()
            ->toBase()
            ->select(['product_id', 'on_hand'])
            ->selectSub($this->ledgerOnHand(), 'ledger_on_hand')
            ->when($productId !== null, fn ($query) => $query->where('product_id', $productId))
            ->orderBy('product_id')
            ->lazy()
            ->each(function (object $row) use (&$drifts): void {
                if ((int) $row->on_hand !== (int) $row->ledger_on_hand) {
                    $drifts[] = [
                        'product_id' => (string) $row->product_id,
                        'on_hand' => (int) $row->on_hand,
                        'ledger_on_hand' => (int) $row->ledger_on_hand,
                    ];
                }
            });

        return $drifts;
    }

    /**
     * Recomputes one balance from the ledger, under the same lock as the Actions. Writes only the cache, never a
     * movement, and leaves past `balance_after` values as they were recorded.
     */
    public function rebuild(string $productId): void
    {
        DB::transaction(function () use ($productId): void {
            $level = $this->ledger->lock([$productId])[$productId];
            $level->on_hand = (int) StockMovement::query()->where('product_id', $productId)->sum('qty');
            $level->save();
        });
    }

    private function ledgerOnHand(): Builder
    {
        return StockMovement::query()
            ->toBase()
            ->selectRaw('coalesce(sum(qty), 0)')
            ->whereColumn('stock_movements.product_id', 'stock_levels.product_id');
    }
}
