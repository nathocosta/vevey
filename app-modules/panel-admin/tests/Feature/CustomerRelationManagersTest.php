<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Filament\Resources\Customers\Pages\EditCustomer;
use Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use Vevey\PanelAdmin\Filament\Resources\Customers\RelationManagers\IdentitiesRelationManager;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;

/**
 * @return Testable<IdentitiesRelationManager>
 */
function contactsOf(Customer $customer): Testable
{
    return Livewire::test(IdentitiesRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => EditCustomer::class]);
}

/**
 * @return Testable<AddressesRelationManager>
 */
function addressesOf(Customer $customer): Testable
{
    return Livewire::test(AddressesRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => EditCustomer::class]);
}

test('the attendant adds a contact and replaces a number, keeping the old one as retired', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $customer = Customer::factory()->create();
    $old = CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();

    contactsOf($customer)
        ->callAction(TestAction::make('addContact')->table(), [
            'type' => ContactType::Email,
            'value' => 'Carla@Example.com',
            'source' => ContactSource::Whatsapp,
        ])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('replaceContact')->table($old), [
            'value' => '(11) 91111-2222',
            'source' => ContactSource::Whatsapp,
        ])
        ->assertHasNoFormErrors();

    expect($old->fresh()?->isRetired())->toBeTrue()
        ->and($customer->identities()->active()->pluck('value')->sort()->values()->all())->toBe(['+5511911112222', 'carla@example.com'])
        ->and($customer->identities()->active()->where('type', ContactType::Whatsapp)->sole()->is_primary)->toBeTrue();
});

test('a contact active for another customer is refused with a notification', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    CustomerIdentity::factory()->whatsapp('+5511911112222')->create();
    $customer = Customer::factory()->create();

    contactsOf($customer)
        ->callAction(TestAction::make('addContact')->table(), [
            'type' => ContactType::Whatsapp,
            'value' => '11 91111-2222',
            'source' => ContactSource::Pos,
        ])
        ->assertNotified();

    expect($customer->identities()->count())->toBe(0);
});

test('contacts are retired and made primary, never deleted, and retired ones offer no action', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create();
    $primary = CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();
    $other = CustomerIdentity::factory()->for($customer)->whatsapp()->create();

    contactsOf($customer)
        ->assertActionDoesNotExist(TestAction::make('delete')->table($primary))
        ->callAction(TestAction::make('setPrimaryContact')->table($other))
        ->callAction(TestAction::make('retireContact')->table($primary))
        ->assertActionHidden(TestAction::make('replaceContact')->table($primary))
        ->assertActionHidden(TestAction::make('setPrimaryContact')->table($primary));

    expect($other->fresh()?->is_primary)->toBeTrue()
        ->and($primary->fresh()?->isRetired())->toBeTrue();
});

test('logistics and deleted customers get no contact or address actions', function (): void {
    $customer = Customer::factory()->create();
    $identity = CustomerIdentity::factory()->for($customer)->create();
    $address = CustomerAddress::factory()->for($customer)->create();

    actingAs(staffWithRole(Roles::Logistics));
    contactsOf($customer)
        ->assertCanSeeTableRecords([$identity])
        ->assertActionHidden(TestAction::make('addContact')->table())
        ->assertActionHidden(TestAction::make('retireContact')->table($identity));

    actingAs(staffWithRole(Roles::Admin));
    $customer->delete();
    contactsOf($customer)
        ->assertActionHidden(TestAction::make('addContact')->table())
        ->assertActionHidden(TestAction::make('replaceContact')->table($identity));
    addressesOf($customer)
        ->assertActionHidden(TestAction::make('create')->table())
        ->assertActionHidden(TestAction::make('edit')->table($address));
});

test('addresses saved in the panel keep one default and deleting the default promotes another', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $customer = Customer::factory()->create();

    $address = [
        'label' => 'Casa',
        'zip_code' => '09015-000',
        'street' => 'Rua das Figueiras',
        'number' => '100',
        'district' => 'Jardim',
        'city' => 'Santo André',
        'state' => 'SP',
    ];

    addressesOf($customer)
        ->callAction(TestAction::make('create')->table(), $address)
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('create')->table(), [...$address, 'label' => 'Trabalho', 'is_default' => true])
        ->assertHasNoFormErrors();

    $home = $customer->addresses()->where('label', 'Casa')->sole();
    $work = $customer->addresses()->where('label', 'Trabalho')->sole();

    expect($home->zip_code)->toBe('09015000')
        ->and($home->is_default)->toBeFalse()
        ->and($work->is_default)->toBeTrue();

    addressesOf($customer)->callAction(TestAction::make('delete')->table($work));

    expect($home->fresh()?->is_default)->toBeTrue();
});

test('the attendant edits addresses but cannot delete them', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $address = CustomerAddress::factory()->default()->create();

    addressesOf($address->customer)
        ->assertActionHidden(TestAction::make('delete')->table($address))
        ->callAction(TestAction::make('edit')->table($address), ['number' => '200'])
        ->assertHasNoFormErrors();

    expect($address->fresh()?->number)->toBe('200')
        ->and($address->fresh()?->is_default)->toBeTrue();
});

test('a contact in use says whose it is: this customer, a deleted one or another one', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $carla = Customer::factory()->create(['name' => 'Carla']);
    $whatsapp = CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->create();
    $bruno = Customer::factory()->create(['name' => 'Bruno']);
    CustomerIdentity::factory()->for($bruno)->whatsapp('+5511933334444')->create();
    $bruno->delete();

    contactsOf($carla)
        ->callAction(TestAction::make('replaceContact')->table($whatsapp), ['value' => '(11) 98765-4321', 'source' => ContactSource::Pos])
        ->assertNotified(__('panel-admin::customers.errors.contact_own', ['value' => '+5511987654321']));

    contactsOf($carla)
        ->callAction(TestAction::make('replaceContact')->table($whatsapp), ['value' => '(11) 93333-4444', 'source' => ContactSource::Pos])
        ->assertNotified(__('panel-admin::customers.errors.contact_in_use_deleted', ['value' => '+5511933334444', 'name' => 'Bruno']));
});
