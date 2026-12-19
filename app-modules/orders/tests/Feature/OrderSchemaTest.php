<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;

test('an order line keeps the snapshot of the product as it was sold', function (): void {
    $product = Product::factory()->onPromotion(brl(900))->create(['sku' => 'BAL-MET-18-ROSE', 'name' => 'Balão rose gold', 'price_cents' => brl(1200)]);

    $item = OrderItem::factory()->for(Order::factory())->create(['product_id' => $product->id, 'quantity' => 3]);
    $product->update(['name' => 'Balão metalizado rose gold', 'price_cents' => brl(1500), 'promo_price_cents' => null]);

    $item->refresh();

    expect($item->sku)->toBe('BAL-MET-18-ROSE')
        ->and($item->name)->toBe('Balão rose gold')
        ->and($item->unit_price_cents->isEqualTo(brl(900)))->toBeTrue()
        ->and($item->total_cents->isEqualTo(brl(2700)))->toBeTrue();
});

test('an order reads its channel, statuses and totals back as enums and Money', function (): void {
    $order = Order::factory()->channel(OrderChannel::Pos)->paid()->delivery(brl(1890))->create(['subtotal_cents' => brl(5000)])->fresh();

    expect($order->channel->isPos())->toBeTrue()
        ->and($order->payment_status->isPaid())->toBeTrue()
        ->and($order->delivery_method)->toBe(DeliveryMethod::Delivery)
        ->and($order->total_cents->isEqualTo(brl(6890)))->toBeTrue();
});

/*
 * The CHECKs on totals exist only on Postgres (see the migrations). These run in CI and are skipped on SQLite.
 */
test('the database refuses an order whose total does not add up', function (): void {
    expect(fn () => Order::factory()->create(['subtotal_cents' => brl(5000), 'total_cents' => brl(4000)]))
        ->toThrow(QueryException::class, 'orders_totals_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses an order line whose total does not follow the quantity', function (): void {
    expect(fn () => OrderItem::factory()->create(['quantity' => 2, 'unit_price_cents' => brl(1000), 'total_cents' => brl(1000)]))
        ->toThrow(QueryException::class, 'order_items_totals_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
