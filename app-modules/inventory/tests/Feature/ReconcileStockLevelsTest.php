<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Events\StockLevelDiverged;
use Vevey\Inventory\Jobs\ReconcileStockLevels;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;

test('a cache that matches the ledger raises no alert', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 3);
    Stock::sellAtTheCounter(Order::factory()->create()->id, $brigadeiro, 2);
    Event::fake([StockLevelDiverged::class]);

    resolve(ReconcileStockLevels::class)->handle();

    Event::assertNotDispatched(StockLevelDiverged::class);
});

/*
 * A drifted cache is reported and left as it is: fixing it is a deliberate `stock:rebuild`, never silent.
 */
test('a cache edited outside the application is reported and left untouched', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 14);
    Stock::receive($vela, 10);
    StockLevel::query()->whereKey($brigadeiro)->update(['on_hand' => 15]);
    Event::fake([StockLevelDiverged::class]);
    $log = Log::spy();

    resolve(ReconcileStockLevels::class)->handle();

    Event::assertDispatchedTimes(StockLevelDiverged::class, 1);
    Event::assertDispatched(StockLevelDiverged::class, fn (StockLevelDiverged $event): bool => $event->productId === $brigadeiro
        && $event->cachedOnHand === 15
        && $event->ledgerOnHand === 14);
    $log->shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $message === 'Stock level diverged'
        && $context['product_id'] === $brigadeiro);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(15);
});
