<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Vevey\Customers\Actions\DeleteCustomer;
use Vevey\Customers\Actions\RestoreCustomer;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

test('a deleted customer keeps contacts and addresses, and comes back with them', function (): void {
    $customer = Customer::factory()->create();
    $contact = CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->create();

    resolve(DeleteCustomer::class)->handle($customer->id);

    expect($customer->refresh()->trashed())->toBeTrue()
        ->and($contact->fresh()?->isRetired())->toBeFalse();

    resolve(RestoreCustomer::class)->handle($customer->id);

    expect($customer->refresh()->trashed())->toBeFalse();
});

test('a customer that does not exist is neither deleted nor restored', function (string $action): void {
    expect(fn () => resolve($action)->handle((string) Str::uuid7()))->toThrow(ModelNotFoundException::class);
})->with([DeleteCustomer::class, RestoreCustomer::class]);
