<?php

declare(strict_types=1);

namespace Vevey\Payments\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Models\PaymentEvent;

/**
 * An unprocessed webhook of the fake provider about a charge nobody knows; link it with for(Payment).
 *
 * @extends Factory<PaymentEvent>
 */
final class PaymentEventFactory extends Factory
{
    protected $model = PaymentEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => null,
            'provider' => PaymentProvider::Fake,
            'event_id' => fn (): string => 'fake_evt_' . Str::lower((string) Str::ulid()),
            'provider_charge_id' => fn (): string => 'fake_ch_' . Str::lower((string) Str::ulid()),
            'type' => 'charge.updated',
            'payload' => [],
            'raw_body' => '{}',
            'headers' => [],
            'processed_at' => null,
        ];
    }

    public function processed(): self
    {
        return $this->state(['processed_at' => now()]);
    }
}
