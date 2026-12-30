<?php

declare(strict_types=1);

namespace Vevey\Customers\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

/**
 * A non-default address in Santo André by default.
 *
 * @extends Factory<CustomerAddress>
 */
final class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'label' => fake()->optional()->randomElement(['Casa', 'Trabalho']),
            'zip_code' => fake()->numerify('090#####'),
            'street' => fake()->streetName(),
            'number' => (string) fake()->buildingNumber(),
            'complement' => fake()->optional()->numerify('Apto ##'),
            'district' => fake()->randomElement(['Centro', 'Vila Assunção', 'Jardim Bela Vista', 'Campestre']),
            'city' => 'Santo André',
            'state' => BrazilianState::SaoPaulo,
            'is_default' => false,
        ];
    }

    public function default(): self
    {
        return $this->state(['is_default' => true]);
    }
}
