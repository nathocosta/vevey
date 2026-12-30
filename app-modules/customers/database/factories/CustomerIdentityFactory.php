<?php

declare(strict_types=1);

namespace Vevey\Customers\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * An active, non-primary mobile phone by default.
 *
 * @extends Factory<CustomerIdentity>
 */
final class CustomerIdentityFactory extends Factory
{
    protected $model = CustomerIdentity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'type' => ContactType::Phone,
            'value' => fake()->unique()->numerify('+55119########'),
            'source' => ContactSource::Pos,
            'is_primary' => false,
        ];
    }

    public function phone(string $value): self
    {
        return $this->state(['type' => ContactType::Phone, 'value' => $value]);
    }

    public function whatsapp(?string $value = null): self
    {
        return $this->state(fn (): array => ['type' => ContactType::Whatsapp, 'value' => $value ?? fake()->unique()->numerify('+55119########')]);
    }

    public function email(?string $value = null): self
    {
        return $this->state(fn (): array => ['type' => ContactType::Email, 'value' => $value ?? fake()->unique()->safeEmail()]);
    }

    public function instagram(?string $value = null): self
    {
        return $this->state(fn (): array => ['type' => ContactType::Instagram, 'value' => $value ?? fake()->unique()->userName()]);
    }

    public function primary(): self
    {
        return $this->state(['is_primary' => true]);
    }

    public function retired(): self
    {
        return $this->state(fn (): array => ['is_primary' => false, 'retired_at' => now()->subMonth()]);
    }

    public function verified(): self
    {
        return $this->state(fn (): array => ['verified_at' => now()]);
    }
}
