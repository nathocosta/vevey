<?php

declare(strict_types=1);

use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

/*
 * ADR 2, decided 2026-12-20: what is reserved is worked out when it is read, from the reservations that still hold
 * stock (active and not yet expired). Nothing about availability depends on the scheduler running.
 */
test('only the reservations still holding stock are subtracted from on hand', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 30);
    Stock::reserve($expired = Order::factory()->create()->id, $brigadeiro, 7);
    travel(31)->minutes();
    Stock::reserve($paid = Order::factory()->create()->id, $brigadeiro, 2);
    Stock::reserve($cancelled = Order::factory()->create()->id, $brigadeiro, 4);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 3);
    resolve(FulfillReservation::class)->handle($paid);
    resolve(ReleaseReservation::class)->handle($cancelled);

    expect(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 28, reserved: 3, available: 25));
});

test('a reservation stops counting the moment it expires, even if the job never runs', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 5);

    travel(30)->minutes();

    expect(Stock::availability($brigadeiro)->reserved)->toBe(0)
        ->and(StockReservation::query()->where('order_id', $order)->sole()->status)->toBe(StockReservationStatus::Active);
});

test('a reservation still counts one second before it expires', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 5);

    travel(30 * 60 - 1)->seconds();

    expect(Stock::availability($brigadeiro)->available)->toBe(15);
});

test('a counter sale beyond the shelf shows as negative availability', function (): void {
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 3);
    Stock::sellAtTheCounter(Order::factory()->create()->id, $vela, 5);

    expect(Stock::availability($vela))
        ->toEqual(new StockAvailabilityData(productId: $vela, onHand: -2, reserved: 0, available: -2));
});

test('several products are answered at once, including one that never had stock', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $prato = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 3);

    $availability = resolve(StockAvailability::class)->forProducts([$prato, $brigadeiro]);

    expect($availability)->toEqual([
        $prato => new StockAvailabilityData(productId: $prato, onHand: 0, reserved: 0, available: 0),
        $brigadeiro => new StockAvailabilityData(productId: $brigadeiro, onHand: 20, reserved: 3, available: 17),
    ]);
});
