<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Auth;
use Vevey\Customers\Models\Customer;

test('a customer logs in on the customers guard with email and password', function (): void {
    $customer = Customer::factory()->withAccount('ana@example.com')->create();

    expect(Auth::guard('customers')->attempt(['email' => 'ANA@example.com ', 'password' => 'password']))->toBeFalse()
        ->and(Auth::guard('customers')->attempt(['email' => 'ana@example.com', 'password' => 'password']))->toBeTrue()
        ->and(Auth::guard('customers')->id())->toBe($customer->id);
});

test('a customer without login cannot log in and the staff guard does not know customers', function (): void {
    Customer::factory()->create(['email' => 'carla@example.com']);
    Customer::factory()->withAccount('ana@example.com')->create();

    expect(Auth::guard('customers')->attempt(['email' => 'carla@example.com', 'password' => '']))->toBeFalse()
        ->and(Auth::guard('web')->attempt(['email' => 'ana@example.com', 'password' => 'password']))->toBeFalse();
});
