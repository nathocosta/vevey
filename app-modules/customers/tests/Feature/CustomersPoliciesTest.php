<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Permissions\Enums\Roles;

/**
 * @return array<string, bool>
 */
function customerAbilities(Roles $role, object $record): array
{
    $gate = Gate::forUser(staffWithRole($role));

    return [
        'viewAny' => $gate->allows('viewAny', $record::class),
        'view' => $gate->allows('view', $record),
        'create' => $gate->allows('create', $record::class),
        'update' => $gate->allows('update', $record),
        'delete' => $gate->allows('delete', $record),
        'restore' => $gate->allows('restore', $record),
        'forceDelete' => $gate->allows('forceDelete', $record),
    ];
}

test('the owner manages and restores customers but never deletes them for good', function (): void {
    expect(customerAbilities(Roles::Admin, Customer::factory()->create()))->toBe([
        'viewAny' => true, 'view' => true, 'create' => true, 'update' => true, 'delete' => true, 'restore' => true, 'forceDelete' => false,
    ]);
});

test('contacts are retired, never deleted, by anyone but the super admin', function (Roles $role): void {
    expect(customerAbilities($role, CustomerIdentity::factory()->create()))->toMatchArray(['update' => true, 'delete' => false, 'forceDelete' => false]);
})->with([Roles::Admin, Roles::Attendant]);

test('the attendant registers and updates customers and addresses but deletes nothing', function (): void {
    $writeOnly = ['viewAny' => true, 'view' => true, 'create' => true, 'update' => true, 'delete' => false, 'restore' => false, 'forceDelete' => false];

    expect(customerAbilities(Roles::Attendant, Customer::factory()->create()))->toBe($writeOnly)
        ->and(customerAbilities(Roles::Attendant, CustomerAddress::factory()->create()))->toBe($writeOnly);
});

test('logistics only reads customers, contacts and addresses', function (): void {
    $readOnly = ['viewAny' => true, 'view' => true, 'create' => false, 'update' => false, 'delete' => false, 'restore' => false, 'forceDelete' => false];

    expect(customerAbilities(Roles::Logistics, Customer::factory()->create()))->toBe($readOnly)
        ->and(customerAbilities(Roles::Logistics, CustomerIdentity::factory()->create()))->toBe($readOnly)
        ->and(customerAbilities(Roles::Logistics, CustomerAddress::factory()->create()))->toBe($readOnly);
});

test('nobody deletes a customer for good, the super admin included: their contacts are kept as history', function (): void {
    $gate = Gate::forUser(staffWithRole(Roles::SuperAdmin));
    $customer = Customer::factory()->create();

    expect($gate->allows('forceDelete', $customer))->toBeFalse()
        ->and($gate->allows('forceDeleteAny', Customer::class))->toBeFalse()
        ->and($gate->allows('delete', $customer))->toBeTrue();
});
