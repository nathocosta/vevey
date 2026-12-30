<?php

declare(strict_types=1);

namespace Vevey\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;

/**
 * A purchase line of a new receipt, written straight to the table: the cached balance is not updated, so use it only
 * to arrange the ledger itself. The product comes from the catalog, which the inventory cannot import (ADR 8):
 * give it with forProduct().
 *
 * @extends Factory<StockMovement>
 */
final class StockMovementFactory extends Factory
{
    protected $model = StockMovement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $qty = fake()->numberBetween(1, 50);

        return [
            'qty' => $qty,
            'reason' => StockMovementReason::Purchase,
            'reference_type' => (new StockOperation)->getMorphClass(),
            'reference_id' => StockOperation::factory(),
            'balance_after' => $qty,
            'user_id' => null,
            'note' => null,
        ];
    }

    public function forProduct(string $productId): self
    {
        return $this->state(['product_id' => $productId]);
    }

    public function forOperation(StockOperation $operation): self
    {
        return $this->state(['reference_type' => $operation->getMorphClass(), 'reference_id' => $operation->id]);
    }
}
