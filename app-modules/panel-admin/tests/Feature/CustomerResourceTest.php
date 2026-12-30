<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Filament\Resources\Customers\CustomerResource;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\CreateCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\EditCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\ListCustomers;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('the attendant registers a WhatsApp customer with contacts typed in any format', function (): void {
    actingAs(staffWithRole(Roles::Attendant));

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'Carla Souza',
            'cpf' => '529.982.247-25',
            'source' => ContactSource::Whatsapp,
            'contacts' => [
                ['type' => ContactType::Whatsapp, 'value' => '(11) 98765-4321'],
                ['type' => ContactType::Instagram, 'value' => '@Carla.Doces'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $customer = Customer::query()->where('name', 'Carla Souza')->sole();

    expect($customer->cpf)->toBe('52998224725')
        ->and($customer->hasAccount())->toBeFalse()
        ->and($customer->identities->pluck('value')->sort()->values()->all())->toBe(['+5511987654321', 'carla.doces']);
});

test('the form refuses an invalid contact, an invalid CPF and the CPF of a deleted customer', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    Customer::factory()->withCpf('52998224725')->create()->delete();

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'Carla',
            'cpf' => '111.111.111-11',
            'source' => ContactSource::Pos,
            'contacts' => [['type' => ContactType::Whatsapp, 'value' => '98765-4321']],
        ])
        ->call('create')
        ->assertHasFormErrors(['cpf', 'contacts.0.value']);

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Carla', 'cpf' => '529.982.247-25', 'source' => ContactSource::Pos, 'contacts' => []])
        ->call('create')
        ->assertHasFormErrors(['cpf' => __('panel-admin::customers.errors.already_registered_deleted')]);

    expect(Customer::query()->where('name', 'Carla')->exists())->toBeFalse();
});

test('registering a contact active for another customer names that customer', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    CustomerIdentity::factory()->for(Customer::factory()->create(['name' => 'Bruno']))->whatsapp('+5511987654321')->create();

    Livewire::test(CreateCustomer::class)
        ->fillForm([
            'name' => 'Carla',
            'source' => ContactSource::Pos,
            'contacts' => [['type' => ContactType::Whatsapp, 'value' => '11 98765-4321']],
        ])
        ->call('create')
        ->assertHasErrors(['data.contacts' => __('panel-admin::customers.errors.contact_in_use', ['value' => '+5511987654321', 'name' => 'Bruno'])]);
});

test('the attendant finds a customer by a phone in any format, an old number or part of the name', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $carla = Customer::factory()->create(['name' => 'Carla Souza']);
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->retired()->create();
    $bruno = Customer::factory()->create(['name' => 'Bruno Lima']);
    CustomerIdentity::factory()->for($bruno)->whatsapp('+5511933334444')->primary()->create();

    Livewire::test(ListCustomers::class)
        ->assertTableColumnStateSet('primary_contact', '+5511911112222', $carla)
        ->searchTable('(11) 98765-4321')
        ->assertCanSeeTableRecords([$carla])
        ->assertCanNotSeeTableRecords([$bruno])
        ->searchTable('lima')
        ->assertCanSeeTableRecords([$bruno])
        ->assertCanNotSeeTableRecords([$carla]);
});

test('the login email is set on creation only and the CPF is validated on edit', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->withAccount('ana@example.com')->create();
    Customer::factory()->withCpf('52998224725')->create();

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])
        ->assertFormFieldDisabled('email')
        ->fillForm(['cpf' => '529.982.247-25'])
        ->call('save')
        ->assertHasFormErrors(['cpf' => __('panel-admin::customers.errors.cpf_taken')]);
});

test('logistics reads customers but cannot register, edit or delete them', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $customer = Customer::factory()->create();

    Livewire::test(ListCustomers::class)
        ->assertCanSeeTableRecords([$customer])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('delete')->table($customer));

    get(CustomerResource::getUrl('edit', ['record' => $customer]))->assertForbidden();
});

test('the owner deletes and restores a customer; the attendant cannot delete', function (): void {
    $customer = Customer::factory()->create();

    actingAs(staffWithRole(Roles::Attendant));
    Livewire::test(ListCustomers::class)->assertActionHidden(TestAction::make('delete')->table($customer));

    actingAs(staffWithRole(Roles::Admin));
    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])->callAction('delete');
    expect($customer->fresh()?->trashed())->toBeTrue();

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])->callAction('restore');
    expect($customer->fresh()?->trashed())->toBeFalse();
});

test('a login email the store cannot use is refused on the email field', function (string $email): void {
    actingAs(staffWithRole(Roles::Attendant));

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Ana', 'email' => $email, 'source' => ContactSource::Web, 'contacts' => []])
        ->call('create')
        ->assertHasFormErrors(['email']);

    expect(Customer::query()->where('name', 'Ana')->exists())->toBeFalse();
})->with(['user@localhost', 'josé@mail.com']);

test("a login email active as another customer's contact is refused on the email field", function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    CustomerIdentity::factory()->for(Customer::factory()->create(['name' => 'Bruno']))->email('ana@example.com')->create();

    Livewire::test(CreateCustomer::class)
        ->fillForm(['name' => 'Ana', 'email' => 'Ana@Example.com', 'source' => ContactSource::Web, 'contacts' => []])
        ->call('create')
        ->assertHasErrors(['data.email' => __('panel-admin::customers.errors.contact_in_use', ['value' => 'ana@example.com', 'name' => 'Bruno'])]);
});

test('a deleted customer cannot be edited until restored', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create(['name' => 'Carla']);
    $customer->delete();

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])
        ->assertFormFieldDisabled('name')
        ->assertFormFieldDisabled('cpf')
        ->assertActionDoesNotExist(TestAction::make('save')->schemaComponent('form-actions', schema: 'content'))
        ->fillForm(['name' => 'Outra'])
        ->call('save');

    expect($customer->fresh()?->name)->toBe('Carla');
});

test('the attendant edits the name and the CPF', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->create(['name' => 'Carla']);

    Livewire::test(EditCustomer::class, ['record' => $customer->getKey()])
        ->fillForm(['name' => 'Carla Souza', 'cpf' => '529.982.247-25'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect($customer->fresh()?->only(['name', 'cpf']))->toBe(['name' => 'Carla Souza', 'cpf' => '52998224725']);
});

test('logistics opens the customer read-only, with contacts and addresses', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $customer = Customer::factory()->create(['name' => 'Carla Souza']);
    CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();

    get(CustomerResource::getUrl('view', ['record' => $customer]))
        ->assertOk()
        ->assertSee('Carla Souza')
        ->assertSee(__('panel-admin::customers.identities.plural_label'))
        ->assertSee(__('panel-admin::customers.addresses.plural_label'));

    Livewire::test(ListCustomers::class)
        ->assertTableActionVisible('view', $customer)
        ->assertTableActionHidden('edit', $customer);
});

test('a customer found by an old number shows that number under the current one', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $carla = Customer::factory()->create(['name' => 'Carla Souza']);
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->retired()->create();
    $retiredMatch = __('panel-admin::customers.customers.retired_match', ['value' => '+5511987654321']);

    Livewire::test(ListCustomers::class)
        ->searchTable('(11) 98765-4321')
        ->assertCanSeeTableRecords([$carla])
        ->assertSee($retiredMatch)
        ->searchTable('(11) 91111-2222')
        ->assertCanSeeTableRecords([$carla])
        ->assertDontSee($retiredMatch);
});
