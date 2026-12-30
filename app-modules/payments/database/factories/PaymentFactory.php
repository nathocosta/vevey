<?php

declare(strict_types=1);

namespace Vevey\Payments\Database\Factories;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;

/**
 * A pending Pix charge of the fake provider that expires in 30 minutes, written straight to the table: the fake
 * provider knows nothing of it (tests that need the provider create charges through CreateCharge). The order comes
 * from a module payments cannot import (ADR 8): give it with forOrder().
 *
 * @extends Factory<Payment>
 */
final class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'amount_cents' => Money::ofMinor(fake()->numberBetween(500, 50_000), MoneyCast::CURRENCY),
            'method' => PaymentMethod::Pix,
            'provider' => PaymentProvider::Fake,
            'provider_id' => fn (): string => 'fake_ch_' . Str::lower((string) Str::ulid()),
            'status' => PaymentStatus::Pending,
            'pix_code' => fake()->regexify('00020126[A-Z0-9]{40}'),
            'expires_at' => now()->addMinutes(30),
            'paid_at' => null,
        ];
    }

    public function forOrder(string $orderId): self
    {
        return $this->state(['order_id' => $orderId]);
    }

    public function paid(): self
    {
        return $this->state(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }

    /**
     * Received at the counter: no provider, born paid.
     */
    public function manual(PaymentMethod $method = PaymentMethod::Cash): self
    {
        return $this->state([
            'method' => $method,
            'provider' => PaymentProvider::Manual,
            'provider_id' => null,
            'pix_code' => null,
            'expires_at' => null,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
        ]);
    }

    public function status(PaymentStatus $status): self
    {
        return $this->state(['status' => $status, 'paid_at' => $status->wasPaid() ? now() : null]);
    }
}
