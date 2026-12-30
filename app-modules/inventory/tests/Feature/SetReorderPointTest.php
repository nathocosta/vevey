<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Tests\Support\Stock;

use function Pest\Laravel\assertDatabaseCount;

test('a product that never had stock can get a reorder point', function (): void {
    $vela = Product::factory()->create()->id;

    resolve(SetReorderPoint::class)->handle($vela, 5);

    expect(Stock::level($vela)->only(['on_hand', 'reorder_point']))
        ->toBe(['on_hand' => 0, 'reorder_point' => 5]);
    assertDatabaseCount('stock_movements', 0);
});

test('changing the reorder point keeps the balance', function (): void {
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 8);

    resolve(SetReorderPoint::class)->handle($vela, null);

    expect(Stock::level($vela)->only(['on_hand', 'reorder_point']))->toBe(['on_hand' => 8, 'reorder_point' => null]);
});

test('raising the reorder point above the balance announces it once', function (): void {
    Event::fake([StockBelowReorderPoint::class]);
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 3);

    resolve(SetReorderPoint::class)->handle($vela, 10);
    resolve(SetReorderPoint::class)->handle($vela, 12);

    Event::assertDispatchedTimes(StockBelowReorderPoint::class, 1);
    Event::assertDispatched(StockBelowReorderPoint::class, fn (StockBelowReorderPoint $event): bool => $event->productId === $vela
        && $event->onHand === 3
        && $event->reorderPoint === 10);
});

test('a reorder point at or below the balance announces nothing', function (): void {
    Event::fake([StockBelowReorderPoint::class]);
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 10);

    resolve(SetReorderPoint::class)->handle($vela, 10);

    Event::assertNotDispatched(StockBelowReorderPoint::class);
});

test('a negative reorder point is refused', function (): void {
    $vela = Product::factory()->create()->id;

    expect(fn () => resolve(SetReorderPoint::class)->handle($vela, -1))
        ->toThrow(InvalidArgumentException::class, 'negative');
});
