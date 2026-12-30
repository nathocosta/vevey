<?php

declare(strict_types=1);

namespace Vevey\Customers\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Vevey\Customers\Models\Customer;

/**
 * A customer without store login by default, like one met at the counter or on WhatsApp.
 *
 * @extends Factory<Customer>
 */
final class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * A random CPF with valid check digits, as 11 digits.
     */
    public static function cpf(): string
    {
        $digits = array_map(static fn (): int => fake()->numberBetween(0, 9), range(1, 9));

        foreach ([9, 10] as $position) {
            $sum = 0;

            foreach ($digits as $index => $digit) {
                $sum += $digit * ($position + 1 - $index);
            }

            $digits[] = ($sum * 10) % 11 % 10;
        }

        return implode('', $digits);
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'cpf' => null,
            'email' => null,
            'password' => null,
        ];
    }

    public function withCpf(?string $cpf = null): self
    {
        return $this->state(fn (): array => ['cpf' => $cpf ?? self::cpf()]);
    }

    /**
     * A customer who activated the store login (password `password`).
     */
    public function withAccount(?string $email = null): self
    {
        return $this->state(fn (): array => [
            'email' => $email ?? fake()->unique()->safeEmail(),
            'password' => 'password',
        ]);
    }
}
