<?php

declare(strict_types=1);

use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function addressForm(array $fields = []): array
{
    return [
        'label' => 'Casa',
        'zip_code' => '09015-000',
        'street' => 'Rua das Figueiras',
        'number' => '100',
        'complement' => '',
        'district' => 'Jardim',
        'city' => 'Santo André',
        'state' => 'SP',
        'is_default' => false,
        ...$fields,
    ];
}

test('addresses keep one default, and deleting it promotes another', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create();

    post(route('admin.customers.addresses.store', $customer), addressForm())->assertSessionHasNoErrors();
    post(route('admin.customers.addresses.store', $customer), addressForm(['label' => 'Trabalho', 'is_default' => true]))->assertSessionHasNoErrors();

    $home = $customer->addresses()->where('label', 'Casa')->sole();
    $work = $customer->addresses()->where('label', 'Trabalho')->sole();

    expect($home->zip_code)->toBe('09015000')
        ->and($home->is_default)->toBeFalse()
        ->and($work->is_default)->toBeTrue();

    delete(route('admin.customers.addresses.destroy', [$customer, $work]))->assertInertiaFlash('toast.tone', 'success');

    expect($home->fresh()?->is_default)->toBeTrue();
});

test('an address needs a real zip code and state', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create();

    post(route('admin.customers.addresses.store', $customer), addressForm(['zip_code' => '123', 'state' => 'XX', 'street' => '']))->assertSessionHasErrors(['zip_code', 'state', 'street']);

    expect($customer->addresses()->exists())->toBeFalse();
});

test('the attendant edits an address and makes it the default, but cannot delete it', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->create();
    CustomerAddress::factory()->for($customer)->default()->create();
    $address = CustomerAddress::factory()->for($customer)->create();

    put(route('admin.customers.addresses.update', [$customer, $address]), addressForm(['number' => '200']))->assertSessionHasNoErrors();
    put(route('admin.customers.addresses.default', [$customer, $address]))->assertInertiaFlash('toast.tone', 'success');
    delete(route('admin.customers.addresses.destroy', [$customer, $address]));

    expect($address->fresh()?->number)->toBe('200')
        ->and($address->fresh()?->is_default)->toBeTrue()
        ->and($customer->addresses()->where('is_default', true)->count())->toBe(1);
});

test('logistics, and anyone on a deleted customer, change no address', function (): void {
    $address = CustomerAddress::factory()->create(['number' => '1']);
    $tryAll = function () use ($address): void {
        post(route('admin.customers.addresses.store', $address->customer_id), addressForm());
        put(route('admin.customers.addresses.update', [$address->customer_id, $address]), addressForm());
    };

    actingAs(staffWithRole(Roles::Logistics));
    $tryAll();
    $address->customer->delete();
    actingAs(staffWithRole(Roles::Admin));
    $tryAll();

    expect(CustomerAddress::query()->sole()->number)->toBe('1');
});
