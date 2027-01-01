<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\DTOs\ContactItemData;
use Vevey\Customers\DTOs\CustomerData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\LoginNeedsEmail;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

test('a customer met on WhatsApp is registered without login, with normalized contacts', function (): void {
    $customer = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(
        name: 'Carla Souza',
        source: ContactSource::Whatsapp,
        cpf: '529.982.247-25',
        contacts: [
            new ContactItemData(ContactType::Whatsapp, '(11) 98765-4321'),
            new ContactItemData(ContactType::Whatsapp, '11 91234-5678'),
            new ContactItemData(ContactType::Whatsapp, '+55 11 98765-4321'),
        ],
    ));

    $identities = CustomerIdentity::query()->where('customer_id', $customer->id)->orderBy('value')->get();

    expect($customer->hasAccount)->toBeFalse()
        ->and($customer->cpf)->toBe('52998224725')
        ->and(Customer::query()->findOrFail($customer->id)->password)->toBeNull()
        ->and($identities->map(fn (CustomerIdentity $identity): array => [$identity->value, $identity->is_primary, $identity->source])->all())->toBe([
            ['+5511912345678', false, ContactSource::Whatsapp],
            ['+5511987654321', true, ContactSource::Whatsapp],
        ]);
});

test('a customer registered with login gets the email as a contact too', function (): void {
    $customer = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(
        name: 'Ana Lima',
        source: ContactSource::Web,
        email: 'Ana.Lima@Example.com',
        password: 'secret-password',
    ));

    $model = Customer::query()->findOrFail($customer->id);

    expect($customer->hasAccount)->toBeTrue()
        ->and($model->email)->toBe('ana.lima@example.com')
        ->and(Hash::check('secret-password', (string) $model->password))->toBeTrue()
        ->and($customer->contacts)->toHaveCount(1)
        ->and($customer->contacts[0]->type)->toBe(ContactType::Email)
        ->and($customer->contacts[0]->value)->toBe('ana.lima@example.com')
        ->and($customer->contacts[0]->isPrimary)->toBeTrue();
});

test('a CPF or email of a deleted customer blocks a new registration so the customer is restored instead', function (): void {
    $deleted = Customer::factory()->withCpf('52998224725')->create();
    $deleted->delete();

    expect(fn (): mixed => resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(name: 'Outra', source: ContactSource::Pos, cpf: '529.982.247-25')))
        ->toThrow(fn (CustomerAlreadyRegistered $exception): bool => $exception->field === 'cpf' && $exception->existingCustomerId === $deleted->id && $exception->existingIsDeleted);
});

test('nothing is registered when a contact is active for another customer', function (): void {
    CustomerIdentity::factory()->whatsapp('+5511987654321')->create();

    expect(fn (): mixed => resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(
        name: 'Carla Souza',
        source: ContactSource::Whatsapp,
        contacts: [new ContactItemData(ContactType::Whatsapp, '(11) 98765-4321')],
    )))->toThrow(ContactAlreadyInUse::class);

    expect(Customer::query()->where('name', 'Carla Souza')->exists())->toBeFalse();
});

test('a retired number can be registered for someone else', function (): void {
    CustomerIdentity::factory()->whatsapp('+5511987654321')->retired()->create();

    $customer = resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(
        name: 'Nova dona do número',
        source: ContactSource::Pos,
        contacts: [new ContactItemData(ContactType::Whatsapp, '11 98765-4321')],
    ));

    expect($customer->contacts[0]->value)->toBe('+5511987654321');
});

test('a password without a login email is refused: a store login needs both', function (): void {
    expect(fn () => resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(name: 'Ana', source: ContactSource::Web, password: 'password')))
        ->toThrow(LoginNeedsEmail::class)
        ->and(Customer::query()->count())->toBe(0);
});

test('a customer has an account only with both email and password', function (): void {
    expect(Customer::factory()->withAccount()->make()->hasAccount())->toBeTrue()
        ->and(Customer::factory()->make(['password' => 'password'])->hasAccount())->toBeFalse()
        ->and(Customer::factory()->make(['email' => 'ana@example.com'])->hasAccount())->toBeFalse();
});

test('customer data is built only from a customer with its contacts loaded', function (): void {
    $customer = Customer::factory()->create();

    expect(fn (): CustomerData => CustomerData::fromModel($customer->fresh() ?? $customer))->toThrow(LogicException::class)
        ->and(CustomerData::fromModel($customer->load('identities'))->id)->toBe($customer->id);
});
