<?php

declare(strict_types=1);

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\Actions\UpdateCustomer;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\DTOs\UpdateCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;

/*
 * The partial unique indexes and the CHECKs exist only on Postgres (see the migrations): they hold even for writes
 * that skip the actions.
 */
test('an active contact belongs to one customer, a retired one does not block', function (): void {
    CustomerIdentity::factory()->whatsapp('+5511987654321')->retired()->create();
    CustomerIdentity::factory()->whatsapp('+5511987654321')->create();

    expect(fn () => CustomerIdentity::factory()->whatsapp('+5511987654321')->create())
        ->toThrow(QueryException::class, 'customer_identities_active_value_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the same number may be a phone and a WhatsApp at once', function (): void {
    $customer = Customer::factory()->create();
    CustomerIdentity::factory()->for($customer)->phone('+5511987654321')->create();
    CustomerIdentity::factory()->for($customer)->whatsapp('+5511987654321')->create();

    expect($customer->identities()->count())->toBe(2);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a customer has one primary active contact per type', function (): void {
    $customer = Customer::factory()->create();
    CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create();
    CustomerIdentity::factory()->for($customer)->phone('+551144211234')->primary()->create();

    expect(fn () => CustomerIdentity::factory()->for($customer)->whatsapp()->primary()->create())
        ->toThrow(QueryException::class, 'customer_identities_primary_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a retired contact is never primary', function (): void {
    expect(fn () => CustomerIdentity::factory()->create(['is_primary' => true, 'retired_at' => now()]))
        ->toThrow(QueryException::class, 'customer_identities_retired_not_primary_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the CPF is unique when present, deleted customers included', function (): void {
    Customer::factory()->count(2)->create();
    Customer::factory()->withCpf('52998224725')->create()->delete();

    expect(fn () => Customer::factory()->withCpf('52998224725')->create())->toThrow(QueryException::class, 'customers_cpf_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the login email is unique when present, deleted customers included', function (): void {
    Customer::factory()->count(2)->create();
    Customer::factory()->withAccount('ana@example.com')->create()->delete();

    expect(fn () => Customer::factory()->withAccount('ana@example.com')->create())->toThrow(QueryException::class, 'customers_email_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the CPF column holds only 11 digits', function (): void {
    $customer = Customer::factory()->create();

    expect(fn () => DB::table('customers')->where('id', $customer->id)->update(['cpf' => '529.982.247']))
        ->toThrow(QueryException::class, 'customers_cpf_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a customer has one default address', function (): void {
    $customer = Customer::factory()->create();
    CustomerAddress::factory()->for($customer)->default()->create();
    CustomerAddress::factory()->for($customer)->create();

    expect(fn () => CustomerAddress::factory()->for($customer)->default()->create())
        ->toThrow(QueryException::class, 'customer_addresses_default_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the address zip code holds only 8 digits and the state only a UF', function (string $column, string $value, string $constraint): void {
    $address = CustomerAddress::factory()->create();

    expect(fn () => DB::table('customer_addresses')->where('id', $address->id)->update([$column => $value]))
        ->toThrow(QueryException::class, $constraint);
})->with([
    ['zip_code', '0901500', 'customer_addresses_zip_code_check'],
    ['state', 'XX', 'customer_addresses_state_check'],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

/*
 * A concurrent write is simulated through a second connection that commits the conflicting row between the action's
 * check and its insert: the unique index refuses the insert and the action still reports the domain exception.
 */
function raceConnection(): ConnectionInterface
{
    config(['database.connections.race' => config('database.connections.' . DB::getDefaultConnection())]);

    return DB::connection('race');
}

test('a registration racing another one for the same CPF still gets CustomerAlreadyRegistered', function (): void {
    $race = raceConnection();
    $rivalId = (string) Str::uuid7();
    Customer::creating(function () use ($race, $rivalId): void {
        $race->table('customers')->insertOrIgnore(['id' => $rivalId, 'name' => 'Rival', 'cpf' => '52998224725', 'created_at' => now(), 'updated_at' => now()]);
    });

    try {
        expect(fn () => resolve(RegisterCustomer::class)->handle(new RegisterCustomerData(name: 'Ana', source: ContactSource::Pos, cpf: '529.982.247-25')))
            ->toThrow(function (CustomerAlreadyRegistered $exception) use ($rivalId): void {
                expect([$exception->field, $exception->existingCustomerId])->toBe(['cpf', $rivalId]);
            });
    } finally {
        $race->table('customers')->where('id', $rivalId)->delete();
        DB::purge('race');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a contact racing another customer for the same number still gets ContactAlreadyInUse', function (): void {
    $race = raceConnection();
    $rivalId = (string) Str::uuid7();
    CustomerIdentity::creating(function () use ($race, $rivalId): void {
        $race->table('customers')->insertOrIgnore(['id' => $rivalId, 'name' => 'Rival', 'created_at' => now(), 'updated_at' => now()]);
        $race->table('customer_identities')->insertOrIgnore([
            'id' => (string) Str::uuid7(), 'customer_id' => $rivalId, 'type' => 'whatsapp', 'value' => '+5511987654321',
            'source' => 'pos', 'is_primary' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    });
    $customer = Customer::factory()->create();

    try {
        expect(fn () => $customer->addContact(ContactType::Whatsapp, '(11) 98765-4321', ContactSource::Pos))
            ->toThrow(function (ContactAlreadyInUse $exception) use ($rivalId): void {
                expect($exception->ownerCustomerId)->toBe($rivalId);
            })
            ->and($customer->identities()->exists())->toBeFalse();
    } finally {
        $race->table('customer_identities')->where('customer_id', $rivalId)->delete();
        $race->table('customers')->where('id', $rivalId)->delete();
        DB::purge('race');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('an edit racing a registration for the same CPF still gets CustomerAlreadyRegistered', function (): void {
    $race = raceConnection();
    $rivalId = (string) Str::uuid7();
    $customer = Customer::factory()->create();
    Customer::updating(function () use ($race, $rivalId): void {
        $race->table('customers')->insertOrIgnore(['id' => $rivalId, 'name' => 'Rival', 'cpf' => '52998224725', 'created_at' => now(), 'updated_at' => now()]);
    });

    try {
        expect(fn () => resolve(UpdateCustomer::class)->handle(new UpdateCustomerData($customer->id, 'Ana', '529.982.247-25')))
            ->toThrow(function (CustomerAlreadyRegistered $exception) use ($rivalId): void {
                expect($exception->existingCustomerId)->toBe($rivalId);
            })
            ->and($customer->fresh()?->cpf)->toBeNull();
    } finally {
        $race->table('customers')->where('id', $rivalId)->delete();
        DB::purge('race');
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the customer foreign keys are indexed', function (): void {
    $indexed = collect(DB::select("select tablename from pg_indexes where indexname in ('customer_identities_customer_id_index', 'customer_addresses_customer_id_index')"))->pluck('tablename')->sort()->values()->all();

    expect($indexed)->toBe(['customer_addresses', 'customer_identities']);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
