<?php

declare(strict_types=1);

namespace Vevey\Orders\Database\Factories;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;

/**
 * A web pickup order waiting for payment, with no items. The total follows subtotal, discount and shipping, overrides included. Lines come from OrderItemFactory.
 *
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => sprintf('VV-%s-%06d', now()->year, fake()->unique()->numberBetween(1, 999_999)),
            'channel' => OrderChannel::Web,
            'payment_status' => OrderPaymentStatus::Pending,
            'fulfillment_status' => FulfillmentStatus::Pending,
            'delivery_method' => DeliveryMethod::Pickup,
            'customer_id' => null,
            'seller_id' => null,
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->numerify('+55119########'),
            'subtotal_cents' => Money::ofMinor(fake()->numberBetween(500, 50_000), MoneyCast::CURRENCY),
            'discount_cents' => Money::zero(MoneyCast::CURRENCY),
            'shipping_cents' => Money::zero(MoneyCast::CURRENCY),
            'total_cents' => fn (array $attributes): Money => $attributes['subtotal_cents']
                ->minus($attributes['discount_cents'])
                ->plus($attributes['shipping_cents']),
        ];
    }

    public function channel(OrderChannel $channel): self
    {
        return $this->state(['channel' => $channel]);
    }

    public function paid(): self
    {
        return $this->state(['payment_status' => OrderPaymentStatus::Paid, 'paid_at' => now()]);
    }

    /**
     * Delivered to an address in Santo André, with the shipping added to the total.
     */
    public function delivery(?Money $shipping = null): self
    {
        $shipping ??= Money::ofMinor(1890, MoneyCast::CURRENCY);

        return $this->state([
            'delivery_method' => DeliveryMethod::Delivery,
            'shipping_zip_code' => '09010000',
            'shipping_street' => fake()->streetName(),
            'shipping_number' => (string) fake()->buildingNumber(),
            'shipping_complement' => null,
            'shipping_district' => 'Centro',
            'shipping_city' => 'Santo André',
            'shipping_state' => 'SP',
            'shipping_method' => 'Sedex',
            'shipping_cents' => $shipping,
        ]);
    }
}
