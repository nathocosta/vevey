<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\ReturnStockData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Support\StockLedger;

/**
 * Returned goods go back on the shelf. The caller says what the return is through its reference; the same reference
 * twice for a product is a repeat (issue #8: until orders records returns, one return per product per order).
 */
final readonly class ReturnStock
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @throws InvalidArgumentException when there are no items, a quantity is not positive or the reference does not exist
     */
    public function handle(ReturnStockData $data): void
    {
        $quantities = $this->ledger->quantitiesByProduct($data->items);
        $this->ledger->assertReferenceExists($data->referenceType, $data->referenceId);

        DB::transaction(function () use ($data, $quantities): void {
            $levels = $this->ledger->lock(array_keys($quantities));

            foreach ($quantities as $productId => $quantity) {
                $this->ledger->record($levels[$productId], $quantity, StockMovementReason::Return, $data->referenceType, $data->referenceId, $data->userId, $data->note);
            }
        });
    }
}
