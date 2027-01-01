<?php

declare(strict_types=1);

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use Vevey\Customers\Actions\UpdateCustomer;
use Vevey\Customers\DTOs\UpdateCustomerData;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;

test('the staff changes the name and the CPF, which is normalized, and a blank CPF removes it', function (): void {
    $customer = Customer::factory()->create(['name' => 'Carla']);

    $updated = resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Carla Souza', '529.982.247-25'));

    expect([$updated->name, $updated->cpf])->toBe(['Carla Souza', '52998224725']);

    resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Carla Souza', ' '));

    expect($customer->fresh()?->cpf)->toBeNull();
});

test("keeping the customer's own CPF is fine, another customer's is refused, deleted ones included", function (): void {
    $customer = Customer::factory()->withCpf('52998224725')->create();
    $deleted = Customer::factory()->withCpf('11144477735')->create();
    $deleted->delete();

    resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Carla', '529.982.247-25'));

    expect(fn () => resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Carla', '111.444.777-35')))
        ->toThrow(function (CustomerAlreadyRegistered $exception) use ($deleted): void {
            expect([$exception->field, $exception->existingCustomerId, $exception->existingIsDeleted])->toBe(['cpf', $deleted->id, true]);
        })
        ->and(fn () => resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Carla', '111.111.111-11')))
        ->toThrow(InvalidCpf::class)
        ->and($customer->fresh()?->cpf)->toBe('52998224725');
});

test('a deleted customer is not changed until restored', function (): void {
    $customer = Customer::factory()->create(['name' => 'Bruno']);
    $customer->delete();

    expect(fn () => resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Outro')))
        ->toThrow(CustomerIsDeleted::class)
        ->and($customer->fresh()?->name)->toBe('Bruno');
});

test('a name that is blank or longer than its column is refused', function (string $name, string $refusal): void {
    $customer = Customer::factory()->create(['name' => 'Carla']);

    expect(fn () => resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, $name)))->toThrow($refusal)
        ->and($customer->fresh()?->name)->toBe('Carla');
})->with([
    'blank' => ['  ', TextIsBlank::class],
    'too long' => [str_repeat('a', 256), TextIsTooLong::class],
]);
