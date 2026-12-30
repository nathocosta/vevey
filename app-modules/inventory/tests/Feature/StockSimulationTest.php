<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\CountStock;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

/*
 * The two days of brigadeiros simulated in ADR 2 (section 4.5), end to end through the Actions.
 */
test('two days of brigadeiros leave the ledger and the balance the ADR describes', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $webA = Order::factory()->create()->id;
    $webB = Order::factory()->create()->id;
    $counter = Order::factory()->create()->id;

    Stock::receive($brigadeiro, 20);
    Stock::reserve($webA, $brigadeiro, 3);
    travel(5)->minutes();
    resolve(FulfillReservation::class)->handle($webA);
    Stock::reserve($webB, $brigadeiro, 5);
    resolve(ReleaseReservation::class)->handle($webB);
    travel(1)->hour();
    Stock::sellAtTheCounter($counter, $brigadeiro, 2);
    travel(1)->day();
    resolve(CountStock::class)->handle(new CountStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [new CountedStockItemData(productId: $brigadeiro, countedQuantity: 14, note: 'quebra')],
    ));

    $history = StockMovement::query()->where('product_id', $brigadeiro)->oldest()->get()
        ->map(fn (StockMovement $movement): array => [$movement->reason->value, $movement->qty, $movement->balance_after])
        ->all();
    expect($history)->toBe([
        ['purchase', 20, 20],
        ['sale', -3, 17],
        ['sale', -2, 15],
        ['adjustment', -1, 14],
    ]);
    expect(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 14, reserved: 0, available: 14));
});
