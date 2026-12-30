<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Vevey\Customers\Actions\AddContact;
use Vevey\Customers\Actions\FindCustomersByContact;
use Vevey\Customers\Actions\ReplaceContact;
use Vevey\Customers\Actions\RetireContact;
use Vevey\Customers\Actions\SetPrimaryContact;
use Vevey\Customers\DTOs\AddContactData;
use Vevey\Customers\DTOs\CustomerMatchData;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\ContactAlreadyRetired;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

test('changing a number retires the old one and the new one takes over as primary', function (): void {
    $old = CustomerIdentity::factory()->whatsapp('+5511987654321')->primary()->create();

    $new = resolve(ReplaceContact::class)->handle(new ReplaceContactData($old->id, '(11) 91111-2222', ContactSource::Whatsapp));

    expect($old->fresh()?->isRetired())->toBeTrue()
        ->and($old->fresh()?->is_primary)->toBeFalse()
        ->and($new->value)->toBe('+5511911112222')
        ->and($new->type)->toBe(ContactType::Whatsapp)
        ->and($new->isPrimary)->toBeTrue()
        ->and(CustomerIdentity::query()->where('customer_id', $old->customer_id)->count())->toBe(2);
});

test('replacing a number with itself in another format changes nothing', function (): void {
    $identity = CustomerIdentity::factory()->phone('+5511987654321')->create();

    resolve(ReplaceContact::class)->handle(new ReplaceContactData($identity->id, '(11) 98765-4321', ContactSource::Pos));

    expect($identity->fresh()?->isRetired())->toBeFalse()
        ->and(CustomerIdentity::query()->count())->toBe(1);
});

test('a retired contact cannot be replaced', function (): void {
    $identity = CustomerIdentity::factory()->retired()->create();

    expect(fn (): mixed => resolve(ReplaceContact::class)->handle(new ReplaceContactData($identity->id, '11 91111-2222', ContactSource::Pos)))
        ->toThrow(ContactAlreadyRetired::class);
});

test('a failed replacement keeps the old contact active', function (): void {
    CustomerIdentity::factory()->whatsapp('+5511911112222')->create();
    $old = CustomerIdentity::factory()->whatsapp('+5511987654321')->primary()->create();

    expect(fn (): mixed => resolve(ReplaceContact::class)->handle(new ReplaceContactData($old->id, '11 91111-2222', ContactSource::Pos)))
        ->toThrow(ContactAlreadyInUse::class);

    expect($old->fresh()?->isRetired())->toBeFalse()
        ->and($old->fresh()?->is_primary)->toBeTrue();
});

test('a second number is added beside the primary one unless asked to replace the primary', function (): void {
    $customer = Customer::factory()->create();
    $first = CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();

    $second = resolve(AddContact::class)->handle(new AddContactData($customer->id, ContactType::Whatsapp, '11 91111-2222', ContactSource::Whatsapp));
    $third = resolve(AddContact::class)->handle(new AddContactData($customer->id, ContactType::Whatsapp, '11 93333-4444', ContactSource::Whatsapp, makePrimary: true));

    expect($second->isPrimary)->toBeFalse()
        ->and($third->isPrimary)->toBeTrue()
        ->and($first->fresh()?->is_primary)->toBeFalse()
        ->and($first->fresh()?->isRetired())->toBeFalse();
});

test('the first contact of a type is primary', function (): void {
    $customer = Customer::factory()->create();
    CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();

    $phone = resolve(AddContact::class)->handle(new AddContactData($customer->id, ContactType::Phone, '(11) 4421-1234', ContactSource::Pos));

    expect($phone->isPrimary)->toBeTrue();
});

test('retiring the primary contact promotes the most recent active one of the same type', function (): void {
    $customer = Customer::factory()->create();
    $primary = CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();
    $older = CustomerIdentity::factory()->for($customer)->whatsapp()->create(['created_at' => now()->subDays(2)]);
    $newer = CustomerIdentity::factory()->for($customer)->whatsapp()->create(['created_at' => now()->subDay()]);
    $phone = CustomerIdentity::factory()->for($customer)->phone('+551144211234')->create();

    resolve(RetireContact::class)->handle($primary->id);

    expect($primary->fresh()?->isRetired())->toBeTrue()
        ->and($newer->fresh()?->is_primary)->toBeTrue()
        ->and($older->fresh()?->is_primary)->toBeFalse()
        ->and($phone->fresh()?->is_primary)->toBeFalse();
});

test('setting a primary contact demotes the previous one and refuses a retired contact', function (): void {
    $customer = Customer::factory()->create();
    $primary = CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();
    $other = CustomerIdentity::factory()->for($customer)->whatsapp()->create();
    $retired = CustomerIdentity::factory()->for($customer)->whatsapp()->retired()->create();

    resolve(SetPrimaryContact::class)->handle($other->id);

    expect($other->fresh()?->is_primary)->toBeTrue()
        ->and($primary->fresh()?->is_primary)->toBeFalse()
        ->and(function () use ($retired): void {
            resolve(SetPrimaryContact::class)->handle($retired->id);
        })->toThrow(ContactAlreadyRetired::class);
});

test('the attendant finds a customer by an old number, flagged as retired, after the current owner of it', function (): void {
    $carla = Customer::factory()->create(['name' => 'Carla']);
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511987654321')->retired()->create();
    CustomerIdentity::factory()->for($carla)->whatsapp('+5511911112222')->primary()->create();
    $bruno = Customer::factory()->create(['name' => 'Bruno']);
    CustomerIdentity::factory()->for($bruno)->whatsapp('+5511987654321')->primary()->create();

    $matches = resolve(FindCustomersByContact::class)->handle('(11) 98765-4321');

    expect(array_map(fn (CustomerMatchData $match): array => [$match->customer->name, $match->isRetired], $matches))->toBe([['Bruno', false], ['Carla', true]])
        ->and($matches[1]->customer->contacts[0]->value)->toBe('+5511911112222');
});

test('a contact search finds deleted customers and nothing for an invalid term', function (): void {
    $customer = Customer::factory()->create();
    CustomerIdentity::factory()->for($customer)->email('maria@example.com')->create();
    $customer->delete();

    $matches = resolve(FindCustomersByContact::class)->handle('Maria@Example.com');

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->customer->deletedAt)->not->toBeNull()
        ->and(resolve(FindCustomersByContact::class)->handle('não é contato'))->toBe([]);
});

test('an identity is normalized on save whoever writes it', function (): void {
    $identity = CustomerIdentity::factory()->create(['type' => ContactType::Phone, 'value' => '(11) 98765-4321']);

    expect($identity->fresh()?->value)->toBe('+5511987654321');
});

test('a stored value the normalizer no longer accepts can still be retired and made primary', function (): void {
    $customer = Customer::factory()->create();
    $legacy = CustomerIdentity::factory()->for($customer)->phone('+5511987654321')->create();
    $other = CustomerIdentity::factory()->for($customer)->phone('+5511911112222')->primary()->create();
    DB::table('customer_identities')->whereIn('id', [$legacy->id, $other->id])->update(['value' => DB::raw("'+55 11 1234 ' || id")]);

    resolve(SetPrimaryContact::class)->handle($legacy->id);
    resolve(RetireContact::class)->handle($other->id);

    expect($legacy->fresh()?->is_primary)->toBeTrue()
        ->and($legacy->fresh()?->value)->toBe('+55 11 1234 ' . $legacy->id)
        ->and($other->fresh()?->isRetired())->toBeTrue();
});

test('a customer holding the number as phone and WhatsApp shows once in the contact search, by the primary one', function (): void {
    $customer = Customer::factory()->create();
    CustomerIdentity::factory()->for($customer)->phone('+5511987654321')->create();
    CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->primary()->create();

    $matches = resolve(FindCustomersByContact::class)->handle('(11) 98765-4321');

    expect($matches)->toHaveCount(1)
        ->and($matches[0]->contact->type)->toBe(ContactType::Whatsapp);
});

test('a contact added straight on the model is checked and normalized like through the action', function (): void {
    CustomerIdentity::factory()->whatsapp('+5511987654321')->create();
    $customer = Customer::factory()->create();

    $identity = $customer->addContact(ContactType::Phone, '(11) 98765-4321', ContactSource::Pos);

    expect($identity->value)->toBe('+5511987654321')
        ->and($identity->is_primary)->toBeTrue()
        ->and(fn () => $customer->addContact(ContactType::Whatsapp, '11 98765-4321', ContactSource::Pos))->toThrow(ContactAlreadyInUse::class);
});
