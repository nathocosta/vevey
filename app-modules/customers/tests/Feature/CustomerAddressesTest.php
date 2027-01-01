<?php

declare(strict_types=1);

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Vevey\Customers\Actions\DeleteAddress;
use Vevey\Customers\Actions\SaveAddress;
use Vevey\Customers\Actions\SetDefaultAddress;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Exceptions\InvalidAddress;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

function addressFor(Customer $customer, bool $makeDefault = false, ?string $addressId = null): SaveAddressData
{
    return new SaveAddressData(
        customerId: $customer->id,
        zipCode: '09015-000',
        street: 'Rua das Figueiras',
        number: '100',
        district: 'Jardim',
        city: 'Santo André',
        state: 'sp',
        label: 'Casa',
        makeDefault: $makeDefault,
        addressId: $addressId,
    );
}

test('the first address becomes the default, with the zip code as digits and the state in upper case', function (): void {
    $customer = Customer::factory()->create();

    $address = resolve(SaveAddress::class)->handle(addressFor($customer));

    expect($address->isDefault)->toBeTrue()
        ->and($address->zipCode)->toBe('09015000')
        ->and($address->state)->toBe(BrazilianState::SaoPaulo);
});

test('a new default address takes over and editing the default keeps it default', function (): void {
    $customer = Customer::factory()->create();
    $first = CustomerAddress::factory()->for($customer)->default()->create();

    $second = resolve(SaveAddress::class)->handle(addressFor($customer, makeDefault: true));
    $edited = resolve(SaveAddress::class)->handle(addressFor($customer, addressId: $second->id));

    expect($first->fresh()?->is_default)->toBeFalse()
        ->and($edited->isDefault)->toBeTrue()
        ->and($edited->id)->toBe($second->id);
});

test('an address of another customer cannot be edited through this one', function (): void {
    $customer = Customer::factory()->create();
    $foreign = CustomerAddress::factory()->create();

    expect(fn (): mixed => resolve(SaveAddress::class)->handle(addressFor($customer, addressId: $foreign->id)))
        ->toThrow(ModelNotFoundException::class);
});

test('deleting the default address promotes the most recent remaining one', function (): void {
    $customer = Customer::factory()->create();
    $default = CustomerAddress::factory()->for($customer)->default()->create();
    $older = CustomerAddress::factory()->for($customer)->create(['created_at' => now()->subDays(2)]);
    $newer = CustomerAddress::factory()->for($customer)->create(['created_at' => now()->subDay()]);

    resolve(DeleteAddress::class)->handle($default->id);

    expect(CustomerAddress::query()->find($default->id))->toBeNull()
        ->and($newer->fresh()?->is_default)->toBeTrue()
        ->and($older->fresh()?->is_default)->toBeFalse();
});

test('setting the default address demotes the previous one', function (): void {
    $customer = Customer::factory()->create();
    $default = CustomerAddress::factory()->for($customer)->default()->create();
    $other = CustomerAddress::factory()->for($customer)->create();

    resolve(SetDefaultAddress::class)->handle($other->id);

    expect($other->fresh()?->is_default)->toBeTrue()
        ->and($default->fresh()?->is_default)->toBeFalse();
});

test('an address with a zip code that is not 8 digits or a state that is no UF is refused', function (string $zipCode, string $state, string $field): void {
    $customer = Customer::factory()->create();
    $data = addressFor($customer);

    expect(fn () => resolve(SaveAddress::class)->handle(new SaveAddressData(
        customerId: $data->customerId,
        zipCode: $zipCode,
        street: $data->street,
        number: $data->number,
        district: $data->district,
        city: $data->city,
        state: $state,
    )))->toThrow(function (InvalidAddress $exception) use ($field): void {
        expect($exception->field)->toBe($field);
    })
        ->and($customer->addresses()->exists())->toBeFalse();
})->with([
    'nine digits' => ['09015-0001', 'SP', 'zip_code'],
    'letters only' => ['abcde-fgh', 'SP', 'zip_code'],
    'no UF' => ['09015-000', 'XX', 'state'],
]);

test('an address without a street, or with one longer than its column, is refused', function (string $street, string $refusal): void {
    $customer = Customer::factory()->create();

    expect(fn () => resolve(SaveAddress::class)->handle(new SaveAddressData($customer->id, '09015-000', $street, '100', 'Jardim', 'Santo André', 'SP')))
        ->toThrow($refusal)
        ->and($customer->addresses()->exists())->toBeFalse();
})->with([
    'blank' => [' ', TextIsBlank::class],
    'too long' => [str_repeat('a', 256), TextIsTooLong::class],
]);

test('the model casts the state to the enum and takes the code as typed', function (BrazilianState|string $state): void {
    $address = CustomerAddress::factory()->create(['state' => $state]);

    expect($address->fresh()?->state)->toBe(BrazilianState::RioDeJaneiro);
})->with([
    'enum' => [BrazilianState::RioDeJaneiro],
    'code' => ['RJ'],
    'typed' => [' rj '],
]);
