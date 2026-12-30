<?php

declare(strict_types=1);

namespace Vevey\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Inventory\Models\StockLevel;

/**
 * An empty balance with no ledger behind it: use it only to arrange the cache itself. The product comes from the
 * catalog, which the inventory cannot import (ADR 8): give it with forProduct().
 *
 * @extends Factory<StockLevel>
 */
final class StockLevelFactory extends Factory
{
    protected $model = StockLevel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'on_hand' => 0,
            'reorder_point' => null,
        ];
    }

    public function forProduct(string $productId): self
    {
        return $this->state(['product_id' => $productId]);
    }
}
