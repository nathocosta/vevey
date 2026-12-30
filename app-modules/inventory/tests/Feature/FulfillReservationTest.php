<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Exceptions\ReservationExpired;
use Vevey\Inventory\Exceptions\ReservationNotFound;
use Vevey\Inventory\Jobs\ReleaseExpiredReservations;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

test('paying an order turns its reservation into a sale referencing the order', function (): void {
    freezeSecond();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);

    resolve(FulfillReservation::class)->handle($order);

    $reservation = StockReservation::query()->where('order_id', $order)->sole();
    expect($reservation->status)->toBe(StockReservationStatus::Fulfilled)
        ->and($reservation->resolved_at?->equalTo(now()))->toBeTrue();
    assertDatabaseHas('stock_movements', [
        'product_id' => $brigadeiro,
        'qty' => -3,
        'reason' => StockMovementReason::Sale->value,
        'reference_type' => 'orders',
        'reference_id' => $order,
        'balance_after' => 17,
        'user_id' => null,
    ]);
    expect(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 17, reserved: 0, available: 17));
});

test('a payment confirmed twice sells once', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);

    resolve(FulfillReservation::class)->handle($order);
    resolve(FulfillReservation::class)->handle($order);

    assertDatabaseCount('stock_movements', 2);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(17);
});

/*
 * A Pix paid after its reservation expired is deferred in the ADR (2026-11-09): the inventory refuses it and
 * leaves the decision to whoever handles the payment.
 */
test('an expired reservation is not turned into a sale', function (bool $releasedByTheJob): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve($order, $brigadeiro, 3);
    travel(31)->minutes();
    if ($releasedByTheJob) {
        resolve(ReleaseExpiredReservations::class)->handle();
    }

    expect(fn () => resolve(FulfillReservation::class)->handle($order))
        ->toThrow(ReservationExpired::class);

    assertDatabaseCount('stock_movements', 1);
    expect(StockReservation::query()->where('order_id', $order)->sole()->status->isFulfilled())->toBeFalse();
})->with([
    'still marked active' => false,
    'already released by the job' => true,
]);

test('an order without a reservation cannot be fulfilled', function (): void {
    $order = Order::factory()->create()->id;

    expect(fn () => resolve(FulfillReservation::class)->handle($order))
        ->toThrow(ReservationNotFound::class);
});

test('a sale that takes the balance below the reorder point announces it once', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 12);
    resolve(SetReorderPoint::class)->handle($brigadeiro, 10);
    $first = Order::factory()->create()->id;
    $second = Order::factory()->create()->id;
    Stock::reserve($first, $brigadeiro, 3);
    Stock::reserve($second, $brigadeiro, 1);
    Event::fake([StockBelowReorderPoint::class]);

    resolve(FulfillReservation::class)->handle($first);
    resolve(FulfillReservation::class)->handle($second);

    Event::assertDispatchedTimes(StockBelowReorderPoint::class, 1);
    Event::assertDispatched(StockBelowReorderPoint::class, fn (StockBelowReorderPoint $event): bool => $event->productId === $brigadeiro
        && $event->onHand === 9
        && $event->reorderPoint === 10);
});

test('a product without a reorder point never announces one', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 5);
    Stock::reserve($order, $brigadeiro, 5);
    Event::fake([StockBelowReorderPoint::class]);

    resolve(FulfillReservation::class)->handle($order);

    Event::assertNotDispatched(StockBelowReorderPoint::class);
});
