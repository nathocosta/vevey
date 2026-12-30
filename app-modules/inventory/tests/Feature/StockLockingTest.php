<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\CountStock;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Inventory\Actions\ReserveStock;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockLedger;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

/*
 * The balances are locked per product, which does not serialize two calls about the same order with different
 * products (two carts {A} and {B} would both pass the "already reserved" check), nor two submits of the same operation
 * with different products. So every Action about an order takes a lock on the order, and every receipt or count a lock
 * on the operation, before the balances: a Postgres advisory lock held until the transaction ends.
 *
 * A test runs inside one open transaction, so a second connection could never get the lock back. These tests read
 * pg_locks instead: the lock the Action took is still held by this session when it returns.
 */

function holdsTheLockOf(string $scope, string $id): bool
{
    return DB::scalar(
        "select exists (
            select 1 from pg_locks
            where locktype = 'advisory' and pid = pg_backend_pid() and objsubid = 2
              and classid::bigint = (hashtext(?)::bigint & 4294967295)
              and objid::bigint = (hashtext(?)::bigint & 4294967295)
        )",
        [$scope, StockLedger::normalizeId($id)],
    ) === true;
}

test('every action about an order locks the order first', function (string $action): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    StockReservation::factory()->forOrder($order)->forProduct($brigadeiro)->create(['qty' => 3]);
    $otherOrder = Order::factory()->create()->id;
    expect(holdsTheLockOf('orders', $order))->toBeFalse();

    match ($action) {
        'reserve' => resolve(ReserveStock::class)->handle(new ReserveStockData($order, [new StockItemData($brigadeiro, 3)], CarbonImmutable::now()->addMinutes(30))),
        'fulfill' => resolve(FulfillReservation::class)->handle($order),
        'release' => resolve(ReleaseReservation::class)->handle($order),
        default => Stock::sellAtTheCounter($order, $brigadeiro, 1),
    };

    expect(holdsTheLockOf('orders', $order))->toBeTrue()
        ->and(holdsTheLockOf('orders', $otherOrder))->toBeFalse();
})->with(['reserve', 'fulfill', 'release', 'sell at the counter'])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a receipt or a count locks its operation first', function (string $type): void {
    $brigadeiro = Product::factory()->create()->id;
    $operation = (string) Str::uuid7();

    if ($type === 'receipt') {
        resolve(ReceiveStock::class)->handle(new ReceiveStockData($operation, null, [new StockItemData($brigadeiro, 5)]));
    } else {
        resolve(CountStock::class)->handle(new CountStockData($operation, null, [new CountedStockItemData($brigadeiro, 5)]));
    }

    expect(holdsTheLockOf('stock_operations', $operation))->toBeTrue();
})->with(['receipt', 'count'])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
