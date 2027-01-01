<?php

declare(strict_types=1);

use App\Exceptions\TextIsBlank;
use Illuminate\Support\Facades\Hash;
use Vevey\Customers\Actions\ChangePassword;
use Vevey\Customers\Actions\UpdateOwnAccount;
use Vevey\Customers\DTOs\ChangePasswordData;
use Vevey\Customers\DTOs\UpdateOwnAccountData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\WrongPassword;
use Vevey\Customers\Models\Customer;

function saveAccount(Customer $customer, string $name, ?string $phone): void
{
    resolve(UpdateOwnAccount::class)->handle(new UpdateOwnAccountData($customer->id, $name, $phone));
}

test('a customer gives a phone, changes it and takes it away, and the old numbers stay in the history', function (): void {
    $maria = Customer::factory()->withCpf('52998224725')->create();

    saveAccount($maria, 'Maria Souza', '(11) 91234-5678');
    expect($maria->fresh()?->name)->toBe('Maria Souza')
        ->and($maria->fresh()?->cpf)->toBe('52998224725')
        ->and($maria->mainPhone()?->value)->toBe('+5511912345678');

    saveAccount($maria, 'Maria Souza', '11 98888-7777');
    expect($maria->mainPhone()?->value)->toBe('+5511988887777');

    saveAccount($maria, 'Maria Souza', null);
    expect($maria->mainPhone())->toBeNull()
        ->and($maria->identities()->where('type', ContactType::Phone)->whereNotNull('retired_at')->count())->toBe(2);
});

test('a WhatsApp number is changed as a WhatsApp, and another number they already have becomes the main one', function (): void {
    $maria = Customer::factory()->create();
    $maria->addContact(ContactType::Whatsapp, '11911111111', ContactSource::Whatsapp);
    $maria->addContact(ContactType::Whatsapp, '11922222222', ContactSource::Whatsapp);

    saveAccount($maria, 'Maria', '11922222222');
    expect($maria->mainPhone()?->value)->toBe('+5511922222222')
        ->and($maria->identities()->active()->where('type', ContactType::Whatsapp)->count())->toBe(2);

    saveAccount($maria, 'Maria', '11933333333');
    expect($maria->mainPhone()?->value)->toBe('+5511933333333')
        ->and($maria->mainPhone()?->type)->toBe(ContactType::Whatsapp);
});

test('a refused phone changes nothing, the name included', function (string $phone, string $exception): void {
    Customer::factory()->create()->addContact(ContactType::Phone, '11955555555', ContactSource::Web);
    $maria = Customer::factory()->create(['name' => 'Maria']);
    $maria->addContact(ContactType::Phone, '11911111111', ContactSource::Web);

    expect(fn () => saveAccount($maria, 'Outro nome', $phone))->toThrow($exception)
        ->and($maria->fresh()?->name)->toBe('Maria')
        ->and($maria->mainPhone()?->value)->toBe('+5511911111111');
})->with([
    'of another customer' => ['11955555555', ContactAlreadyInUse::class],
    'not a phone' => ['123', InvalidContact::class],
]);

test('a blank name and a deleted customer are refused', function (): void {
    $maria = Customer::factory()->create();
    expect(fn () => saveAccount($maria, ' ', null))->toThrow(TextIsBlank::class);

    $maria->delete();
    expect(fn () => saveAccount($maria, 'Maria', null))->toThrow(CustomerIsDeleted::class);
});

test('the password changes only for who knows the current one, and forgets the other devices', function (): void {
    $maria = Customer::factory()->create(['password' => 'segredo-da-maria']);
    $maria->setRememberToken('antigo');
    $maria->save();

    expect(fn () => resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, 'errada', 'senha-nova-1')))->toThrow(WrongPassword::class);
    resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, 'segredo-da-maria', 'senha-nova-1'));

    $maria->refresh();
    expect(Hash::check('senha-nova-1', (string) $maria->password))->toBeTrue()
        ->and($maria->getRememberToken())->not->toBe('antigo');
});

test('a customer without a password cannot change it', function (): void {
    $maria = Customer::factory()->create(['password' => null]);

    expect(fn () => resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, '', 'senha-nova-1')))->toThrow(WrongPassword::class);
});

test('taking the phone away leaves no other number in its place', function (): void {
    $maria = Customer::factory()->create();
    $maria->addContact(ContactType::Whatsapp, '11911111111', ContactSource::Whatsapp);
    $maria->addContact(ContactType::Phone, '11922222222', ContactSource::Web);
    $maria->addContact(ContactType::Instagram, 'maria', ContactSource::Web);

    saveAccount($maria, 'Maria', null);

    expect($maria->mainPhone())->toBeNull()
        ->and($maria->identities()->active()->where('type', ContactType::Instagram)->count())->toBe(1);
});

test('a deleted customer cannot change the password', function (): void {
    $maria = Customer::factory()->create(['password' => 'segredo-da-maria']);
    $maria->delete();

    expect(fn () => resolve(ChangePassword::class)->handle(new ChangePasswordData($maria->id, 'segredo-da-maria', 'senha-nova-1')))->toThrow(CustomerIsDeleted::class);
});
