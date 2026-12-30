<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Support\StockLedger;

/**
 * "Entrada": goods arrived (invoice or kitchen production). One receipt operation, one purchase line per product.
 * The same operation id twice is a double submit and changes nothing.
 */
final readonly class ReceiveStock
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @throws InvalidArgumentException when there are no items, a quantity is not positive or the operation id is invalid or taken by a count
     */
    public function handle(ReceiveStockData $data): void
    {
        $quantities = $this->ledger->quantitiesByProduct($data->items);

        DB::transaction(function () use ($data, $quantities): void {
            $this->ledger->lockOperation($data->operationId);
            $levels = $this->ledger->lock(array_keys($quantities));

            $operation = $this->ledger->openOperation($data->operationId, StockOperationType::Receipt, [
                'document' => $data->document,
                'user_id' => $data->userId,
                'note' => $data->note,
            ]);

            if (! $operation instanceof StockOperation) {
                return;
            }

            foreach ($quantities as $productId => $quantity) {
                $this->ledger->record($levels[$productId], $quantity, StockMovementReason::Purchase, $operation->getMorphClass(), $operation->id, $data->userId);
            }
        });
    }
}
