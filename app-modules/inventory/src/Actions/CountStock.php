<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Support\StockLedger;

/**
 * "Contagem / ajuste" (ADR 5): people type what they counted, never the new balance. Under the lock the system writes
 * the difference as an adjustment; a product that matches gets no line, but the count operation is kept.
 * The same operation id twice is a double submit and changes nothing.
 */
final readonly class CountStock
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @throws InvalidArgumentException when there are no items, a product is counted twice, a count is negative or the operation id is invalid or taken by a receipt
     */
    public function handle(CountStockData $data): void
    {
        $counts = $this->countsByProduct($data->items);

        DB::transaction(function () use ($data, $counts): void {
            $this->ledger->lockOperation($data->operationId);
            $levels = $this->ledger->lock(array_keys($counts));

            $operation = $this->ledger->openOperation($data->operationId, StockOperationType::Count, [
                'user_id' => $data->userId,
                'note' => $data->note,
            ]);

            if (! $operation instanceof StockOperation) {
                return;
            }

            foreach ($counts as $productId => $count) {
                $difference = $count->countedQuantity - $levels[$productId]->on_hand;

                if ($difference !== 0) {
                    $this->ledger->record($levels[$productId], $difference, StockMovementReason::Adjustment, $operation->getMorphClass(), $operation->id, $data->userId, $count->note);
                }
            }
        });
    }

    /**
     * @param  list<CountedStockItemData>  $items
     * @return array<string, CountedStockItemData>
     */
    private function countsByProduct(array $items): array
    {
        throw_if($items === [], InvalidArgumentException::class, 'A stock operation needs at least one item.');

        $counts = [];
        foreach ($items as $item) {
            throw_if($item->countedQuantity < 0, InvalidArgumentException::class, 'A counted quantity cannot be negative.');
            $productId = StockLedger::normalizeId($item->productId);
            throw_if(isset($counts[$productId]), InvalidArgumentException::class, 'A product can be counted only once per count.');
            $counts[$productId] = $item;
        }

        return $counts;
    }
}
