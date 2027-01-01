<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Exceptions\ReorderPointIsNegative;
use Vevey\Inventory\Support\StockLedger;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * Sets the minimum stock that triggers the reorder alert, or clears it with null. The only value of a balance that
 * people set; the balance itself is never touched. A point raised above the current balance announces the product
 * as below it, once, like a sale crossing it would.
 */
final readonly class SetReorderPoint
{
    public function __construct(
        private StockLedger $ledger,
        private PublishToOutbox $outbox,
    ) {}

    /**
     * @throws ReorderPointIsNegative
     */
    public function handle(string $productId, ?int $reorderPoint): void
    {
        throw_if($reorderPoint !== null && $reorderPoint < 0, ReorderPointIsNegative::class, $reorderPoint);

        DB::transaction(function () use ($productId, $reorderPoint): void {
            $level = $this->ledger->lock([$productId])[$productId];
            $wasBelow = $level->isBelowReorderPoint();
            $level->reorder_point = $reorderPoint;
            $level->save();

            if (! $wasBelow && $level->isBelowReorderPoint()) {
                $this->outbox->handle(new StockBelowReorderPoint($productId, $level->on_hand, $reorderPoint));
            }
        });
    }
}
