<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Gate;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

/**
 * The abilities a role is granted on the inventory models, as `{model}.{ability}`. The records come from a real
 * receipt and reservation, so every model has one row to check `view`, `update` and `delete` against.
 *
 * @return list<string>
 */
function inventoryAbilities(Roles $role): array
{
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 3);
    $gate = Gate::forUser(staffWithRole($role));
    $records = [
        'operation' => StockOperation::query()->sole(),
        'movement' => StockMovement::query()->sole(),
        'level' => StockLevel::query()->sole(),
        'reservation' => StockReservation::query()->sole(),
    ];

    $abilities = [];
    foreach ($records as $name => $record) {
        foreach (['viewAny', 'create'] as $ability) {
            $abilities["{$name}.{$ability}"] = $gate->allows($ability, $record::class);
        }

        foreach (['view', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
            $abilities["{$name}.{$ability}"] = $gate->allows($ability, $record);
        }
    }

    return array_keys(array_filter($abilities));
}

$readEverything = [
    'operation.viewAny', 'operation.view',
    'movement.viewAny', 'movement.view',
    'level.viewAny', 'level.view',
    'reservation.viewAny', 'reservation.view',
];

test('the owner reads everything, posts receipts and counts and sets the reorder point', function () use ($readEverything): void {
    expect(inventoryAbilities(Roles::Admin))->toEqualCanonicalizing([
        ...$readEverything,
        'operation.create',
        'level.update',
    ]);
});

test('logistics reads everything and posts receipts and counts', function () use ($readEverything): void {
    expect(inventoryAbilities(Roles::Logistics))->toEqualCanonicalizing([
        ...$readEverything,
        'operation.create',
    ]);
});

test('counter staff only read the stock', function () use ($readEverything): void {
    expect(inventoryAbilities(Roles::Attendant))->toEqualCanonicalizing($readEverything);
});

/*
 * The ledger is append-only and balances and reservations are written only by the Actions: no permission,
 * not even the super admin's, edits them by hand.
 */
test('not even the super admin edits the ledger, a balance or a reservation by hand', function () use ($readEverything): void {
    expect(inventoryAbilities(Roles::SuperAdmin))->toEqualCanonicalizing([
        ...$readEverything,
        'operation.create',
        'level.update',
    ]);
});
