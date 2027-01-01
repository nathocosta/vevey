<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('the attendant adds a contact and replaces a number, keeping the old one as retired', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->create();
    $old = CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();

    post(route('admin.customers.contacts.store', $customer), ['type' => 'email', 'value' => 'Carla@Example.com', 'source' => 'whatsapp', 'make_primary' => false])->assertSessionHasNoErrors();
    put(route('admin.customers.contacts.update', [$customer, $old]), ['value' => '(11) 91111-2222', 'source' => 'whatsapp'])->assertSessionHasNoErrors();

    expect($old->fresh()?->isRetired())->toBeTrue()
        ->and($customer->identities()->active()->pluck('value')->sort()->values()->all())->toBe(['+5511911112222', 'carla@example.com'])
        ->and($customer->identities()->active()->where('type', ContactType::Whatsapp)->sole()->is_primary)->toBeTrue();
});

test('contacts are made primary and retired, and a retired one does not change again', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create();
    $primary = CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();
    $other = CustomerIdentity::factory()->for($customer)->whatsapp()->create();

    put(route('admin.customers.contacts.primary', [$customer, $other]))->assertInertiaFlash('toast.tone', 'success');
    delete(route('admin.customers.contacts.destroy', [$customer, $primary]))->assertInertiaFlash('toast.tone', 'success');
    put(route('admin.customers.contacts.primary', [$customer, $primary]))->assertInertiaFlash('toast.tone', 'danger');

    expect($other->fresh()?->is_primary)->toBeTrue()
        ->and($primary->fresh()?->isRetired())->toBeTrue()
        ->and($primary->fresh()?->is_primary)->toBeFalse();
});

test('a contact in use says whose it is: this customer, a deleted one or another one', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $carla = Customer::factory()->create(['name' => 'Carla']);
    $whatsapp = CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->create();
    $bruno = Customer::factory()->create(['name' => 'Bruno']);
    CustomerIdentity::factory()->for($bruno)->whatsapp('+5511933334444')->create();
    $bruno->delete();
    CustomerIdentity::factory()->for(Customer::factory()->create(['name' => 'Davi']))->whatsapp('+5511955556666')->create();
    $replaceBy = fn (string $number): TestResponse => put(route('admin.customers.contacts.update', [$carla, $whatsapp]), ['value' => $number, 'source' => 'pos']);

    $replaceBy('(11) 98765-4321')->assertSessionHasErrors(['value' => __('panel-admin::customers.errors.contact_own', ['value' => '+5511987654321'])]);
    $replaceBy('(11) 93333-4444')->assertSessionHasErrors(['value' => __('panel-admin::customers.errors.contact_in_use_deleted', ['value' => '+5511933334444', 'name' => 'Bruno'])]);
    $replaceBy('(11) 95555-6666')->assertSessionHasErrors(['value' => __('panel-admin::customers.errors.contact_in_use', ['value' => '+5511955556666', 'name' => 'Davi'])]);

    expect($whatsapp->fresh()?->isRetired())->toBeFalse();
});

test('a contact is reached only through its own customer', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $identity = CustomerIdentity::factory()->create();

    delete(route('admin.customers.contacts.destroy', [Customer::factory()->create(), $identity]));

    expect($identity->fresh()?->isRetired())->toBeFalse();
});

test('logistics, and anyone on a deleted customer, change no contact', function (): void {
    $customer = Customer::factory()->create();
    $identity = CustomerIdentity::factory()->for($customer)->create();
    $tryAll = function () use ($customer, $identity): void {
        post(route('admin.customers.contacts.store', $customer), ['type' => 'email', 'value' => 'a@example.com', 'source' => 'pos']);
        delete(route('admin.customers.contacts.destroy', [$customer, $identity]));
    };

    actingAs(staffWithRole(Roles::Logistics));
    $tryAll();
    $customer->delete();
    actingAs(staffWithRole(Roles::Admin));
    $tryAll();

    expect(CustomerIdentity::query()->count())->toBe(1)
        ->and($identity->fresh()?->isRetired())->toBeFalse();
});
