<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReserveStock;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\DTOs\StockShortageData;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Inventory\Exceptions\OrderAlreadyReserved;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

test('a reservation holds stock for the order without touching the ledger', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    $expiresAt = CarbonImmutable::now()->addMinutes(30);

    resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: [new StockItemData(productId: $brigadeiro, quantity: 3)],
        expiresAt: $expiresAt,
    ));

    $reservation = StockReservation::query()->where('order_id', $order)->sole();
    expect($reservation->product_id)->toBe($brigadeiro)
        ->and($reservation->qty)->toBe(3)
        ->and($reservation->status)->toBe(StockReservationStatus::Active)
        ->and($reservation->expires_at->equalTo($expiresAt))->toBeTrue()
        ->and($reservation->resolved_at)->toBeNull();
    expect(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 20, reserved: 3, available: 17));
    assertDatabaseCount('stock_movements', 1);
});

test('an order cannot reserve more than is available and then reserves nothing at all', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::receive($vela, 2);

    $reserve = fn () => resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: [
            new StockItemData(productId: $brigadeiro, quantity: 3),
            new StockItemData(productId: $vela, quantity: 5),
        ],
        expiresAt: CarbonImmutable::now()->addMinutes(30),
    ));

    expect($reserve)->toThrow(function (InsufficientStock $exception) use ($vela): void {
        expect($exception->shortages)->toEqual([new StockShortageData(productId: $vela, requested: 5, available: 2)]);
    });
    assertDatabaseCount('stock_reservations', 0);
    expect(Stock::availability($brigadeiro)->reserved)->toBe(0);
});

test('stock reserved by another order is not available', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 15);

    expect(fn () => Stock::reserve(Order::factory()->create()->id, $brigadeiro, 6))
        ->toThrow(InsufficientStock::class);

    expect(Stock::availability($brigadeiro)->reserved)->toBe(15);
});

test('a product that never had stock cannot be reserved', function (): void {
    $prato = Product::factory()->create()->id;

    expect(fn () => Stock::reserve(Order::factory()->create()->id, $prato, 1))
        ->toThrow(function (InsufficientStock $exception) use ($prato): void {
            expect($exception->shortages)->toEqual([new StockShortageData(productId: $prato, requested: 1, available: 0)]);
        });
});

test('a negative balance from the counter cannot be reserved by the site', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 2);

    expect(fn () => Stock::reserve(Order::factory()->create()->id, $brigadeiro, 1))
        ->toThrow(InsufficientStock::class);
});

test('an expired reservation stops holding stock and is released when another order reserves', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $abandoned = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($abandoned, $brigadeiro, 15);
    travel(31)->minutes();

    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 10);

    $released = StockReservation::query()->where('order_id', $abandoned)->sole();
    expect($released->status)->toBe(StockReservationStatus::Released)
        ->and($released->resolved_at?->equalTo(now()))->toBeTrue();
    expect(Stock::availability($brigadeiro)->reserved)->toBe(10);
});

/*
 * With the job stopped, the old reservation is still marked active and the unique index on (order, product) would
 * refuse the new one: ReserveStock marks it released first.
 */
test('an order whose reservation expired can reserve again while the job is not running', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);
    travel(31)->minutes();

    Stock::reserve($order, $brigadeiro, 3);

    expect(StockReservation::query()->where('order_id', $order)->pluck('status')->all())
        ->toEqualCanonicalizing([StockReservationStatus::Released, StockReservationStatus::Active])
        ->and(Stock::availability($brigadeiro)->reserved)->toBe(3);
});

test('reserving again for the same order keeps the first reservation', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);

    Stock::reserve($order, $brigadeiro, 3);

    assertDatabaseCount('stock_reservations', 1);
    expect(Stock::availability($brigadeiro)->reserved)->toBe(3);
});

/*
 * Repeating the same reservation is a retry. A different one means the cart changed after the stock was held: the
 * inventory refuses it instead of keeping the old lines, so a new product is never sold without having been reserved.
 */
test('an order that already holds stock cannot reserve a different cart', function (array $newCart): void {
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::receive($vela, 20);
    Stock::reserve($order, $brigadeiro, 3);

    expect(fn () => resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: array_values(array_map(fn (array $line): StockItemData => new StockItemData($line[0] === 'brigadeiro' ? $brigadeiro : $vela, $line[1]), $newCart)),
        expiresAt: CarbonImmutable::now()->addMinutes(30),
    )))->toThrow(OrderAlreadyReserved::class);

    expect(StockReservation::query()->where('order_id', $order)->sole()->qty)->toBe(3)
        ->and(Stock::availability($vela)->reserved)->toBe(0);
})->with([
    'another quantity' => [[['brigadeiro', 5]]],
    'one more product' => [[['brigadeiro', 3], ['vela', 1]]],
]);

test('the same product twice in one order is reserved as one line', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: [
            new StockItemData(productId: $brigadeiro, quantity: 2),
            new StockItemData(productId: $brigadeiro, quantity: 4),
        ],
        expiresAt: CarbonImmutable::now()->addMinutes(30),
    ));

    expect(StockReservation::query()->where('order_id', $order)->sole()->qty)->toBe(6);
});

test('a reservation that would expire immediately is refused', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    expect(fn () => Stock::reserve(Order::factory()->create()->id, $brigadeiro, 1, CarbonImmutable::now()))
        ->toThrow(InvalidArgumentException::class, 'future');

    assertDatabaseCount('stock_reservations', 0);
});

/*
 * A paid order keeps its reservations as fulfilled. A late retry of the checkout must not hold the stock a second time:
 * the shop window would lose it for the length of a new reservation.
 */
test('reserving the same cart again after the order was paid holds nothing more', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);
    resolve(FulfillReservation::class)->handle($order);

    Stock::reserve($order, $brigadeiro, 3);

    expect(StockReservation::query()->where('order_id', $order)->pluck('status')->all())
        ->toBe([StockReservationStatus::Fulfilled])
        ->and(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 17, reserved: 0, available: 17));
});

test('a paid order cannot reserve a different cart', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);
    resolve(FulfillReservation::class)->handle($order);

    expect(fn () => Stock::reserve($order, $brigadeiro, 5))->toThrow(OrderAlreadyReserved::class);

    expect(Stock::availability($brigadeiro)->reserved)->toBe(0);
});

/*
 * With the job stopped, an expired line of a product that is no longer in the cart is still marked active. It holds
 * nothing, so it must not make the new cart look different from what the order holds.
 */
test('an expired line of a product that left the cart does not block the new cart', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::receive($vela, 20);
    resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: [new StockItemData($brigadeiro, 3), new StockItemData($vela, 1)],
        expiresAt: CarbonImmutable::now()->addMinutes(30),
    ));
    travel(31)->minutes();

    Stock::reserve($order, $brigadeiro, 3);

    expect(StockReservation::query()->where('order_id', $order)->where('product_id', $vela)->sole()->status)
        ->toBe(StockReservationStatus::Released)
        ->and(Stock::availability($brigadeiro)->reserved)->toBe(3);
});

/*
 * Laravel writes a date without its offset. An expiry built in UTC (a payment gateway, a queue worker in UTC) would be
 * read in the app's zone, three hours later, and hold the stock for three and a half hours instead of thirty minutes.
 */
test('an expiry given in another time zone holds the stock for the same thirty minutes', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 3, CarbonImmutable::now('UTC')->addMinutes(30));

    travel(29)->minutes();
    expect(Stock::availability($brigadeiro)->reserved)->toBe(3);
    travel(2)->minutes();
    expect(Stock::availability($brigadeiro)->reserved)->toBe(0);
});

/*
 * Product ids come from other modules as strings. Postgres prints uuids in lower case, so an id in upper case must
 * name the same product instead of looking like one with no stock.
 */
test('a product id in upper case names the same product', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive(strtoupper($brigadeiro), 20);

    Stock::reserve(Order::factory()->create()->id, strtoupper($brigadeiro), 3);

    expect(Stock::availability(strtoupper($brigadeiro)))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 20, reserved: 3, available: 17));
});
