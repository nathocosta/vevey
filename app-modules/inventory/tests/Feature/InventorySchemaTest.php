<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Enums\StockMovementDirection;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Orders\Models\Order;

/*
 * The ledger is append-only in the application: nothing outside the Actions edits history.
 */
test('a movement cannot be changed or deleted once written', function (Closure $change): void {
    $movement = StockMovement::factory()->forProduct(Product::factory()->create()->id)->create(['qty' => 6]);

    expect(fn () => $change($movement))->toThrow(LogicException::class, 'append-only');

    expect($movement->fresh()?->qty)->toBe(6);
})->with([
    'update' => fn (StockMovement $movement) => $movement->update(['qty' => 99]),
    'delete' => fn (StockMovement $movement) => $movement->delete(),
]);

test('a receipt or count operation cannot be changed or deleted once written', function (Closure $change): void {
    $operation = StockOperation::factory()->create(['document' => 'NF 4512']);

    expect(fn () => $change($operation))->toThrow(LogicException::class, 'append-only');

    expect($operation->fresh()?->document)->toBe('NF 4512');
})->with([
    'update' => fn (StockOperation $operation) => $operation->update(['document' => 'NF 9999']),
    'delete' => fn (StockOperation $operation) => $operation->delete(),
]);

/*
 * ADR 2: the balance is never typed in. Only the reorder point can be filled; on hand moves through the Actions, so
 * a form bound to the model cannot overwrite the ledger.
 */
test('a balance only accepts its reorder point from mass assignment', function (): void {
    $level = StockLevel::factory()->forProduct(Product::factory()->create()->id)->create(['on_hand' => 5]);

    $level->fill(['on_hand' => 99, 'reorder_point' => 2]);

    expect($level->only(['on_hand', 'reorder_point']))->toBe(['on_hand' => 5, 'reorder_point' => 2]);
});

/*
 * From here on: the generated columns, CHECKs and partial unique index exist only on Postgres (see the migrations).
 */
test('the database derives the direction from the sign of the quantity', function (int $qty, StockMovementReason $reason, StockMovementDirection $direction): void {
    $movement = StockMovement::factory()->forProduct(Product::factory()->create()->id)->create(['qty' => $qty, 'reason' => $reason]);

    expect($movement->fresh()?->direction)->toBe($direction);
})->with([
    'in' => [5, StockMovementReason::Purchase, StockMovementDirection::In],
    'out' => [-3, StockMovementReason::Sale, StockMovementDirection::Out],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the application cannot write the direction', function (): void {
    $movement = StockMovement::factory()->forProduct(Product::factory()->create()->id)->make();

    expect(fn () => DB::table('stock_movements')->insert([
        ...$movement->getAttributes(),
        'id' => (string) Str::uuid7(),
        'direction' => StockMovementDirection::Out->value,
    ]))->toThrow(QueryException::class, 'direction');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses a movement of zero', function (): void {
    expect(fn () => StockMovement::factory()->forProduct(Product::factory()->create()->id)->create(['qty' => 0, 'reason' => StockMovementReason::Adjustment]))
        ->toThrow(QueryException::class, 'stock_movements_qty_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses a movement whose sign contradicts its reason', function (StockMovementReason $reason, int $qty): void {
    expect(fn () => StockMovement::factory()->forProduct(Product::factory()->create()->id)->create(['qty' => $qty, 'reason' => $reason]))
        ->toThrow(QueryException::class, 'stock_movements_reason_sign_check');
})->with([
    'purchase going out' => [StockMovementReason::Purchase, -1],
    'sale coming in' => [StockMovementReason::Sale, 1],
    'return going out' => [StockMovementReason::Return, -1],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses the same reference twice for the same product and reason', function (): void {
    $product = Product::factory()->create()->id;
    $operation = StockOperation::factory()->create();
    StockMovement::factory()->forProduct($product)->forOperation($operation)->create();

    expect(fn () => StockMovement::factory()->forProduct($product)->forOperation($operation)->create())
        ->toThrow(QueryException::class, 'stock_movements_reference_unique');
});

test('the database refuses a negative reorder point', function (): void {
    expect(fn () => StockLevel::factory()->forProduct(Product::factory()->create()->id)->create(['reorder_point' => -1]))
        ->toThrow(QueryException::class, 'stock_levels_reorder_point_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses a reservation of zero', function (): void {
    expect(fn () => StockReservation::factory()->forProduct(Product::factory()->create()->id)->forOrder(Order::factory()->create()->id)->create(['qty' => 0]))
        ->toThrow(QueryException::class, 'stock_reservations_qty_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database keeps the resolved date in step with the status', function (StockReservationStatus $status, bool $resolved): void {
    expect(fn () => StockReservation::factory()->forProduct(Product::factory()->create()->id)->forOrder(Order::factory()->create()->id)->create([
        'status' => $status,
        'resolved_at' => $resolved ? now() : null,
    ]))->toThrow(QueryException::class, 'stock_reservations_resolved_at_check');
})->with([
    'active but resolved' => [StockReservationStatus::Active, true],
    'released without a date' => [StockReservationStatus::Released, false],
    'fulfilled without a date' => [StockReservationStatus::Fulfilled, false],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('an order holds at most one active reservation per product', function (): void {
    $reservation = StockReservation::factory()->forProduct(Product::factory()->create()->id)->forOrder(Order::factory()->create()->id);
    $reservation->create();

    expect(fn () => $reservation->create())
        ->toThrow(QueryException::class, 'stock_reservations_active_unique');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a released reservation does not stop the same order from reserving the product again', function (): void {
    $reservation = StockReservation::factory()->forProduct(Product::factory()->create()->id)->forOrder(Order::factory()->create()->id);
    $reservation->released()->create();

    $active = $reservation->create();

    expect($active->exists)->toBeTrue();
});

test('the database refuses stock rows for a product or an order that does not exist', function (Closure $create): void {
    expect($create)->toThrow(QueryException::class, 'foreign key');
})->with([
    'balance of an unknown product' => fn () => StockLevel::factory()->forProduct((string) Str::uuid7())->create(),
    'movement of an unknown product' => fn () => StockMovement::factory()->forProduct((string) Str::uuid7())->create(),
    'reservation for an unknown order' => fn () => StockReservation::factory()->forProduct(Product::factory()->create()->id)->forOrder((string) Str::uuid7())->create(),
]);

/*
 * Laravel writes timestamps without an offset and Postgres reads them in the session time zone. If the server runs in
 * UTC (the CI image does) and the app in America/Sao_Paulo, a reservation made now reads as expired three hours ago
 * in PHP while SQL still counts it. The connection sets the session to the app's zone, whatever the server default.
 */
test('the database session reads and writes times in the application time zone', function (): void {
    expect(config('database.connections.pgsql.timezone'))->toBe(config('app.timezone'))
        ->and(DB::selectOne('show timezone')->TimeZone)->toBe(config('app.timezone'));
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

/*
 * The unique on (reference_type, reference_id, reason, product_id) already serves every lookup by reference, so the
 * reference needs no index of its own: it would only cost a second write per movement.
 */
test('the reference of a movement is indexed only by the idempotency unique', function (): void {
    $indexes = DB::table('pg_indexes')
        ->where('tablename', 'stock_movements')
        ->where('indexdef', 'like', '%reference_type%')
        ->orderBy('indexname')
        ->pluck('indexname')
        ->all();

    expect($indexes)->toBe(['stock_movements_reference_unique']);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
