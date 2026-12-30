<?php

declare(strict_types=1);

namespace Vevey\Payments\Database\Factories;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Models\PaymentRefund;

/**
 * A refund the provider concluded, of a payment given with for(Payment).
 *
 * @extends Factory<PaymentRefund>
 */
final class PaymentRefundFactory extends Factory
{
    protected $model = PaymentRefund::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount_cents' => Money::ofMinor(fake()->numberBetween(100, 500), MoneyCast::CURRENCY),
            'status' => PaymentRefundStatus::Succeeded,
            'provider_refund_id' => null,
            'reason' => fake()->sentence(),
            'user_id' => null,
            'refunded_at' => now(),
        ];
    }
}
