<?php

declare(strict_types=1);

use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\freezeSecond;

test('releasing an order frees its reserved stock and leaves the ledger alone', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 5);

    resolve(ReleaseReservation::class)->handle($order);

    $reservation = StockReservation::query()->where('order_id', $order)->sole();
    expect($reservation->status)->toBe(StockReservationStatus::Released)
        ->and($reservation->resolved_at?->equalTo(now()))->toBeTrue();
    expect(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 20, reserved: 0, available: 20));
    assertDatabaseCount('stock_movements', 1);
});

test('releasing an order twice changes nothing the second time', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 5);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 4);
    resolve(ReleaseReservation::class)->handle($order);

    resolve(ReleaseReservation::class)->handle($order);

    expect(Stock::availability($brigadeiro)->reserved)->toBe(4);
});

test('a reservation already turned into a sale is not released', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);
    resolve(FulfillReservation::class)->handle($order);

    resolve(ReleaseReservation::class)->handle($order);

    expect(StockReservation::query()->where('order_id', $order)->sole()->status)->toBe(StockReservationStatus::Fulfilled)
        ->and(Stock::level($brigadeiro)->on_hand)->toBe(17);
});
