<?php

declare(strict_types=1);

namespace Vevey\Inventory\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockReservation;

/**
 * An active reservation that expires in 30 minutes, written straight to the table: the cached balance is not updated.
 * Order and product come from modules the inventory cannot import (ADR 8): give them with forOrder() and forProduct().
 *
 * @extends Factory<StockReservation>
 */
final class StockReservationFactory extends Factory
{
    protected $model = StockReservation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'qty' => fake()->numberBetween(1, 5),
            'status' => StockReservationStatus::Active,
            'expires_at' => now()->addMinutes(30),
            'resolved_at' => null,
        ];
    }

    public function forOrder(string $orderId): self
    {
        return $this->state(['order_id' => $orderId]);
    }

    public function forProduct(string $productId): self
    {
        return $this->state(['product_id' => $productId]);
    }

    public function released(): self
    {
        return $this->state(['status' => StockReservationStatus::Released, 'resolved_at' => now()]);
    }
}
