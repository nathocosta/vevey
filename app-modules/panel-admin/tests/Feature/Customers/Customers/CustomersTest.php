<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function customerForm(array $fields = []): array
{
    return ['name' => 'Carla', 'cpf' => '', 'email' => '', 'source' => 'pos', 'contacts' => [], ...$fields];
}

/**
 * @param  array<string, string>  $filters
 * @return list<array<string, mixed>>
 */
function listedCustomers(array $filters = []): array
{
    return get(route('admin.customers.index', ['filter' => $filters]))->assertOk()->inertiaProps('page.rows');
}

test('the attendant registers a WhatsApp customer with contacts typed in any format', function (): void {
    actingAs(staffWithRole(Roles::Attendant));

    $response = post(route('admin.customers.store'), customerForm([
        'name' => 'Carla Souza',
        'cpf' => '529.982.247-25',
        'source' => 'whatsapp',
        'contacts' => [['type' => 'whatsapp', 'value' => '(11) 98765-4321'], ['type' => 'instagram', 'value' => '@Carla.Doces']],
    ]));

    $customer = Customer::query()->where('name', 'Carla Souza')->sole();
    $response->assertRedirect(route('admin.customers.show', $customer));
    expect($customer->cpf)->toBe('52998224725')
        ->and($customer->hasAccount())->toBeFalse()
        ->and($customer->identities->pluck('value')->sort()->values()->all())->toBe(['+5511987654321', 'carla.doces']);
});

test('the form refuses an invalid contact, an invalid CPF and the CPF of a deleted customer', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    Customer::factory()->withCpf('52998224725')->create()->delete();

    post(route('admin.customers.store'), customerForm(['cpf' => '111.111.111-11', 'contacts' => [['type' => 'whatsapp', 'value' => '98765-4321']]]))->assertSessionHasErrors(['cpf', 'contacts.0.value']);
    post(route('admin.customers.store'), customerForm(['cpf' => '529.982.247-25']))->assertSessionHasErrors(['cpf' => __('panel-admin::customers.errors.already_registered_deleted')]);

    expect(Customer::query()->exists())->toBeFalse();
});

test('a contact active for another customer names that customer', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    CustomerIdentity::factory()->for(Customer::factory()->create(['name' => 'Bruno']))->whatsapp('+5511987654321')->create();
    CustomerIdentity::factory()->for(Customer::factory()->create(['name' => 'Davi']))->email('ana@example.com')->create();

    post(route('admin.customers.store'), customerForm(['contacts' => [['type' => 'whatsapp', 'value' => '11 98765-4321']]]))
        ->assertSessionHasErrors(['contacts' => __('panel-admin::customers.errors.contact_in_use', ['value' => '+5511987654321', 'name' => 'Bruno'])]);
    post(route('admin.customers.store'), customerForm(['email' => 'Ana@Example.com']))
        ->assertSessionHasErrors(['email' => __('panel-admin::customers.errors.contact_in_use', ['value' => 'ana@example.com', 'name' => 'Davi'])]);
});

test('a login email the store cannot use is refused on the email field', function (string $email): void {
    actingAs(staffWithRole(Roles::Attendant));

    post(route('admin.customers.store'), customerForm(['email' => $email]))->assertSessionHasErrors('email');

    expect(Customer::query()->exists())->toBeFalse();
})->with(['user@localhost', 'josé@mail.com']);

test('the attendant finds a customer by a phone in any format, an old number or part of the name', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $carla = Customer::factory()->create(['name' => 'Carla Souza']);
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->retired()->create();
    $bruno = Customer::factory()->withAccount('bruno@example.com')->create(['name' => 'Bruno Lima']);

    $byOldNumber = listedCustomers(['search' => '(11) 98765-4321']);
    $byNumber = listedCustomers(['search' => '(11) 91111-2222']);

    expect(array_column($byOldNumber, 'id'))->toBe([$carla->id])
        ->and($byOldNumber[0]['contact'])->toBe('+5511911112222')
        ->and($byOldNumber[0]['retiredMatch'])->toBe('+5511987654321')
        ->and(array_column($byNumber, 'id'))->toBe([$carla->id])
        ->and($byNumber[0]['retiredMatch'])->toBeNull()
        ->and(array_column(listedCustomers(['search' => 'lima']), 'id'))->toBe([$bruno->id])
        ->and(array_column(listedCustomers(['has_account' => '1']), 'id'))->toBe([$bruno->id])
        ->and(array_column(listedCustomers(['has_account' => '0']), 'id'))->toBe([$carla->id]);
});

test('the attendant edits the name and the CPF, never to one already taken', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->create(['name' => 'Carla']);
    Customer::factory()->withCpf('52998224725')->create();

    put(route('admin.customers.update', $customer), ['name' => 'Carla', 'cpf' => '529.982.247-25'])->assertSessionHasErrors(['cpf' => __('panel-admin::customers.errors.cpf_taken')]);
    put(route('admin.customers.update', $customer), ['name' => 'Carla Souza', 'cpf' => '111.444.777-35'])->assertSessionHasNoErrors();

    expect($customer->fresh()?->only(['name', 'cpf']))->toBe(['name' => 'Carla Souza', 'cpf' => '11144477735']);
});

test('logistics reads customers, with contacts and addresses, and changes nothing', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $customer = Customer::factory()->create(['name' => 'Carla Souza']);
    CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();
    CustomerAddress::factory()->for($customer)->create();

    get(route('admin.customers.show', $customer))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('customer.name', 'Carla Souza')
        ->has('customer.contacts', 1)
        ->has('customer.addresses', 1)
        ->where('customer.canUpdate', false)
        ->where('customer.canAddContact', false)
        ->where('customer.canChangeContacts', false)
        ->where('customer.canAddAddress', false)
        ->where('customer.canDelete', false));
    get(route('admin.customers.create'))->assertForbidden();
    put(route('admin.customers.update', $customer), ['name' => 'Outra', 'cpf' => '']);

    expect($customer->fresh()?->name)->toBe('Carla Souza');
});

test('the owner deletes and restores a customer; the attendant cannot', function (): void {
    $customer = Customer::factory()->create();

    actingAs(staffWithRole(Roles::Attendant));
    post(route('admin.customers.trash.store'), ['ids' => [$customer->id]]);
    expect($customer->fresh()?->trashed())->toBeFalse();

    actingAs(staffWithRole(Roles::Admin));
    post(route('admin.customers.trash.store'), ['ids' => [$customer->id]])->assertInertiaFlash('toast.tone', 'success');
    expect($customer->fresh()?->trashed())->toBeTrue();
    delete(route('admin.customers.trash.destroy'), ['ids' => [$customer->id]])->assertSessionHasNoErrors();
    expect($customer->fresh()?->trashed())->toBeFalse();
});

test('a deleted customer is shown, and nothing about them changes until restored', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create(['name' => 'Carla']);
    $customer->delete();

    get(route('admin.customers.show', $customer))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('customer.isDeleted', true)
        ->where('customer.canRestore', true)
        ->where('customer.canUpdate', false)
        ->where('customer.canAddContact', false)
        ->where('customer.canAddAddress', false));
    put(route('admin.customers.update', $customer), ['name' => 'Outra', 'cpf' => '']);

    expect($customer->fresh()?->name)->toBe('Carla');
});
