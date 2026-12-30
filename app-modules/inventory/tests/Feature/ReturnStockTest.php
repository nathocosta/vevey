<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\ReturnStock;
use Vevey\Inventory\DTOs\ReturnStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function returnOneBrigadeiro(string $referenceId, string $brigadeiro): void
{
    resolve(ReturnStock::class)->handle(new ReturnStockData(
        referenceType: 'orders',
        referenceId: $referenceId,
        items: [new StockItemData(productId: $brigadeiro, quantity: 1)],
        userId: null,
        note: 'Cliente devolveu 1 de 3',
    ));
}

test('a return puts the stock back under the reference the caller gives', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 14);

    returnOneBrigadeiro($order, $brigadeiro);

    assertDatabaseHas('stock_movements', [
        'product_id' => $brigadeiro,
        'qty' => 1,
        'reason' => StockMovementReason::Return->value,
        'reference_type' => 'orders',
        'reference_id' => $order,
        'balance_after' => 15,
        'note' => 'Cliente devolveu 1 de 3',
    ]);
});

/*
 * Until orders decides how returns are recorded (issue #8), one return per product per reference.
 */
test('a second return with the same reference is taken as a repeat', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 14);

    returnOneBrigadeiro($order, $brigadeiro);
    returnOneBrigadeiro($order, $brigadeiro);

    assertDatabaseCount('stock_movements', 2);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(15);
});

/*
 * Review bug 8 (decided 2026-12-20): a reference the morph map cannot resolve would be written for good (the ledger is
 * append-only) and break the movements page of the panel, which loads the origin of every row it shows.
 */
test('a return is refused when its reference cannot be found', function (string $referenceType, Closure $referenceId, string $message): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 14);

    expect(fn () => resolve(ReturnStock::class)->handle(new ReturnStockData(
        referenceType: $referenceType,
        referenceId: $referenceId(),
        items: [new StockItemData(productId: $brigadeiro, quantity: 1)],
        userId: null,
    )))->toThrow(InvalidArgumentException::class, $message);

    assertDatabaseCount('stock_movements', 1);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(14);
})->with([
    'a type outside the morph map' => ['order', fn (): string => Order::factory()->create()->id, 'Unknown stock reference type'],
    'an order that does not exist' => ['orders', fn (): string => (string) Str::uuid7(), 'does not exist'],
    'a reference that is not an id' => ['orders', fn (): string => 'VV-2026-000101', 'not a valid id'],
]);
