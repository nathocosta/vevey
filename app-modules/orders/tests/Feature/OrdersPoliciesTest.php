<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Permissions\Enums\Roles;

/**
 * @return list<string> what the role may do to the record, out of every ability a policy answers
 */
function orderAbilities(Roles $role, object $record): array
{
    $gate = Gate::forUser(staffWithRole($role));
    $abilities = ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'replicate', 'reorder'];

    return array_values(array_filter($abilities, fn (string $ability): bool => $gate->allows($ability, in_array($ability, ['viewAny', 'create', 'deleteAny', 'reorder'], true) ? $record::class : $record)));
}

test('the owner and the attendant sell, everyone walks an order along delivery, and nobody deletes one', function (Roles $role, bool $sells): void {
    expect(orderAbilities($role, Order::factory()->create()))->toBe($sells ? ['viewAny', 'view', 'create', 'update'] : ['viewAny', 'view', 'update']);
})->with([
    'super admin' => [Roles::SuperAdmin, true],
    'owner' => [Roles::Admin, true],
    'attendant' => [Roles::Attendant, true],
    'logistics' => [Roles::Logistics, false],
]);

test('lines and history are only read, by everyone', function (Roles $role): void {
    expect(orderAbilities($role, OrderItem::factory()->create()))->toBe(['viewAny', 'view'])
        ->and(orderAbilities($role, OrderStatusHistory::factory()->create()))->toBe(['viewAny', 'view']);
})->with([Roles::SuperAdmin, Roles::Admin, Roles::Attendant, Roles::Logistics]);
