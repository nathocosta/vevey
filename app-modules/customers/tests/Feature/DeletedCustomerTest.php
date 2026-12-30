<?php

declare(strict_types=1);

use Vevey\Customers\Actions\AddContact;
use Vevey\Customers\Actions\DeleteAddress;
use Vevey\Customers\Actions\ReplaceContact;
use Vevey\Customers\Actions\RetireContact;
use Vevey\Customers\Actions\SaveAddress;
use Vevey\Customers\Actions\SetDefaultAddress;
use Vevey\Customers\Actions\SetPrimaryContact;
use Vevey\Customers\DTOs\AddContactData;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;

/*
 * A deleted customer is read-only in the domain, not only in the panel: every change refuses with CustomerIsDeleted
 * until the customer is restored.
 */
test("a deleted customer's contacts and addresses do not change", function (Closure $change): void {
    $customer = Customer::factory()->create();
    $identity = CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->create();
    $address = CustomerAddress::factory()->for($customer)->create();
    $customer->delete();

    expect(fn () => $change($customer, $identity, $address))->toThrow(CustomerIsDeleted::class)
        ->and($identity->fresh()?->isRetired())->toBeFalse()
        ->and($customer->identities()->count())->toBe(1)
        ->and($customer->addresses()->count())->toBe(1);
})->with([
    'add contact' => [fn (Customer $customer) => resolve(AddContact::class)->handle(new AddContactData($customer->id, ContactType::Phone, '(11) 4421-1234', ContactSource::Pos))],
    'add contact on the model' => [fn (Customer $customer): CustomerIdentity => $customer->addContact(ContactType::Phone, '(11) 4421-1234', ContactSource::Pos)],
    'replace contact' => [fn (Customer $customer, CustomerIdentity $identity) => resolve(ReplaceContact::class)->handle(new ReplaceContactData($identity->id, '(11) 91111-2222', ContactSource::Pos))],
    'retire contact' => [fn (Customer $customer, CustomerIdentity $identity) => resolve(RetireContact::class)->handle($identity->id)],
    'set primary contact' => [fn (Customer $customer, CustomerIdentity $identity) => resolve(SetPrimaryContact::class)->handle($identity->id)],
    'save address' => [fn (Customer $customer, CustomerIdentity $identity, CustomerAddress $address) => resolve(SaveAddress::class)->handle(new SaveAddressData(
        customerId: $customer->id, zipCode: '09015-000', street: 'Rua A', number: '1', district: 'Centro', city: 'Santo André', state: 'SP', addressId: $address->id,
    ))],
    'delete address' => [fn (Customer $customer, CustomerIdentity $identity, CustomerAddress $address) => resolve(DeleteAddress::class)->handle($address->id)],
    'set default address' => [fn (Customer $customer, CustomerIdentity $identity, CustomerAddress $address) => resolve(SetDefaultAddress::class)->handle($address->id)],
]);

test('a restored customer changes again', function (): void {
    $customer = Customer::factory()->create();
    $customer->delete();
    $customer->restore();

    $contact = resolve(AddContact::class)->handle(new AddContactData($customer->id, ContactType::Phone, '(11) 4421-1234', ContactSource::Pos));

    expect($contact->value)->toBe('+551144211234');
});
