<?php

declare(strict_types=1);

namespace Vevey\Orders\Database\Factories;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Catalog\Models\Product;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;

/**
 * A line without discount whose snapshot is copied from the product and whose total follows the quantity.
 *
 * @extends Factory<OrderItem>
 */
final class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'sku' => fn (array $attributes): string => $this->product($attributes)->sku,
            'name' => fn (array $attributes): string => $this->product($attributes)->name,
            'quantity' => fake()->numberBetween(1, 5),
            'unit_price_cents' => fn (array $attributes): Money => $this->product($attributes)->sale_price,
            'discount_cents' => Money::zero(MoneyCast::CURRENCY),
            'total_cents' => fn (array $attributes): Money => $attributes['unit_price_cents']
                ->multipliedBy($attributes['quantity'])
                ->minus($attributes['discount_cents']),
            'product_snapshot' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(array $attributes): Product
    {
        return Product::query()->whereKey($attributes['product_id'])->firstOrFail();
    }
}
