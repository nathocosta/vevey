<?php

declare(strict_types=1);

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReserveStock;
use Vevey\Inventory\Actions\SellWithoutReservation;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\SellStockData;
use Vevey\Inventory\DTOs\StockAvailabilityData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockLedger;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

test('a counter sale leaves the shop in the ledger with the order as reference', function (): void {
    $carla = User::factory()->create();
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 17);

    resolve(SellWithoutReservation::class)->handle(new SellStockData(
        orderId: $order,
        items: [new StockItemData(productId: $brigadeiro, quantity: 2)],
        userId: $carla->id,
    ));

    assertDatabaseHas('stock_movements', [
        'product_id' => $brigadeiro,
        'qty' => -2,
        'reason' => StockMovementReason::Sale->value,
        'reference_type' => 'orders',
        'reference_id' => $order,
        'balance_after' => 15,
        'user_id' => $carla->id,
    ]);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(15);
});

/*
 * ADR 5: the product is on the shelf even when the system says zero, so the counter never blocks a sale.
 */
test('a counter sale can take the balance below zero and announces it', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 1);
    Event::fake([StockWentNegative::class]);

    Stock::sellAtTheCounter($order, $brigadeiro, 3);

    expect(Stock::level($brigadeiro)->on_hand)->toBe(-2);
    Event::assertDispatched(StockWentNegative::class, fn (StockWentNegative $event): bool => $event->productId === $brigadeiro
        && $event->onHand === -2);
});

test('a balance that is already negative is not announced again', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 1);
    Event::fake([StockWentNegative::class]);

    Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 1);

    Event::assertNotDispatched(StockWentNegative::class);
});

test('recording the same counter sale twice sells once', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 17);

    Stock::sellAtTheCounter($order, $brigadeiro, 2);
    Stock::sellAtTheCounter($order, $brigadeiro, 2);

    assertDatabaseCount('stock_movements', 2);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(15);
});

test('a counter sale with a quantity that is not positive is refused', function (): void {
    $brigadeiro = Product::factory()->create()->id;

    expect(fn () => Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 0))
        ->toThrow(InvalidArgumentException::class, 'positive');

    assertDatabaseCount('stock_movements', 0);
});

/*
 * Bug 4 of the review (decided 2026-12-20): a site or WhatsApp order paid at the counter. The counter sale closes the
 * order's reservations, so the units are not counted as sold and as reserved at the same time.
 */
test('an order that reserved and is paid at the counter stops holding stock', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 5);
    Stock::reserve($order, $brigadeiro, 3);

    Stock::sellAtTheCounter($order, $brigadeiro, 3);

    expect(StockReservation::query()->where('order_id', $order)->sole()->status)->toBe(StockReservationStatus::Fulfilled)
        ->and(Stock::availability($brigadeiro))
        ->toEqual(new StockAvailabilityData(productId: $brigadeiro, onHand: 2, reserved: 0, available: 2));
});

test('a customer who takes more at the counter than was reserved is sold the final quantity in one line', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 10);
    Stock::reserve($order, $brigadeiro, 3);

    Stock::sellAtTheCounter($order, $brigadeiro, 5);

    expect(StockMovement::query()->where('reason', StockMovementReason::Sale)->sole()->qty)->toBe(-5)
        ->and(Stock::availability($brigadeiro)->available)->toBe(5);
});

test('a reserved product the customer does not take at the counter is released', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 10);
    Stock::receive($vela, 4);
    resolve(ReserveStock::class)->handle(new ReserveStockData(
        orderId: $order,
        items: [new StockItemData(productId: $brigadeiro, quantity: 3), new StockItemData(productId: $vela, quantity: 1)],
        expiresAt: CarbonImmutable::now()->addMinutes(30),
    ));

    Stock::sellAtTheCounter($order, $brigadeiro, 3);

    expect(StockReservation::query()->where('order_id', $order)->pluck('status', 'product_id')->all())
        ->toEqual([$brigadeiro => StockReservationStatus::Fulfilled, $vela => StockReservationStatus::Released])
        ->and(Stock::availability($vela))
        ->toEqual(new StockAvailabilityData(productId: $vela, onHand: 4, reserved: 0, available: 4));
});

test('a payment confirmed after the counter sale sells nothing more', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create()->id;
    Stock::receive($brigadeiro, 5);
    Stock::reserve($order, $brigadeiro, 3);
    Stock::sellAtTheCounter($order, $brigadeiro, 3);

    resolve(FulfillReservation::class)->handle($order);

    expect(Stock::level($brigadeiro)->on_hand)->toBe(2);
    assertDatabaseCount('stock_movements', 2);
});

test('a counter sale for an order that does not exist is refused', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 5);

    expect(fn () => Stock::sellAtTheCounter((string) Str::uuid7(), $brigadeiro, 1))
        ->toThrow(InvalidArgumentException::class, 'does not exist');

    expect(Stock::level($brigadeiro)->on_hand)->toBe(5);
});

/*
 * The inventory cannot import the orders module (ADR 8), so it writes the alias as a string: this keeps the two from
 * drifting apart if orders ever renames it.
 */
test('the order reference the inventory writes is the orders module alias in the morph map', function (): void {
    expect(Relation::getMorphedModel(StockLedger::ORDER_REFERENCE))->toBe(Order::class);
});
