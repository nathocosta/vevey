<?php

declare(strict_types=1);

use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Jobs\ReleaseExpiredReservations;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

/*
 * Housekeeping only: an expired reservation already stopped counting when it expired (see StockAvailabilityTest).
 */
test('the job marks released only the reservations past their expiry', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $expired = Order::factory()->create()->id;
    $current = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($expired, $brigadeiro, 5);
    travel(20)->minutes();
    Stock::reserve($current, $brigadeiro, 3);
    travel(11)->minutes();

    resolve(ReleaseExpiredReservations::class)->handle();

    expect(StockReservation::query()->where('order_id', $expired)->sole()->status)->toBe(StockReservationStatus::Released)
        ->and(StockReservation::query()->where('order_id', $current)->sole()->status)->toBe(StockReservationStatus::Active);
    expect(Stock::availability($brigadeiro)->reserved)->toBe(3);
});
