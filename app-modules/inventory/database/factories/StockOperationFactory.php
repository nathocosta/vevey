<?php

declare(strict_types=1);

namespace Vevey\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Models\StockOperation;

/**
 * A receipt posted without a user. Tests that need the ledger behind it post it through ReceiveStock instead.
 *
 * @extends Factory<StockOperation>
 */
final class StockOperationFactory extends Factory
{
    protected $model = StockOperation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => StockOperationType::Receipt,
            'document' => fake()->optional()->numerify('NF ####'),
            'user_id' => null,
            'note' => null,
        ];
    }

    public function stockCount(): self
    {
        return $this->state(['type' => StockOperationType::Count, 'document' => null]);
    }
}
