<?php

declare(strict_types=1);

use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Actions\CancelUnpaidOrder;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Shared\Tests\Support\Outbox;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

test('an order is cancelled 10 minutes after its Pix expires, not before, and only once', function (): void {
    $placed = Orders::site();

    travel(39)->minutes();
    artisan('orders:cancel-unpaid');
    expect(Orders::find($placed->order->id)->cancelled_at)->toBeNull();

    travel(1)->minutes();
    artisan('orders:cancel-unpaid');
    artisan('orders:cancel-unpaid');

    $order = Orders::find($placed->order->id);
    expect($order->cancelled_at)->not->toBeNull()
        ->and($order->fulfillment_status->isCancelled())->toBeTrue()
        ->and($order->payment_status->isExpired())->toBeTrue()
        ->and(Stock::availability($order->items->firstOrFail()->product_id)->available)->toBe(10)
        ->and($order->statusHistories()->where('to_status', 'cancelled')->sole()->note)->toBe('Pix vencido sem pagamento');
});

test('a Pix paid in time whose notice was lost is found in the last query and the order is kept', function (): void {
    $placed = Orders::site();
    Charges::gateway()->markAsPaid(Charges::providerId($placed->charge));

    travel(40)->minutes();
    artisan('orders:cancel-unpaid');

    $order = Orders::find($placed->order->id);
    expect($order->cancelled_at)->toBeNull()
        ->and($order->payment_status->isPaid())->toBeTrue();
});

test('with no answer from the provider the order is cancelled all the same', function (): void {
    $placed = Orders::site();
    Payment::query()->whereKey($placed->charge->paymentId)->update(['provider_id' => 'unknown']);

    travel(40)->minutes();
    artisan('orders:cancel-unpaid');

    expect(Orders::find($placed->order->id)->cancelled_at)->not->toBeNull();
});

test('a payment confirmed after the cancellation takes no stock, leaves the order cancelled and tells the owner', function (): void {
    $placed = Orders::site();
    travel(40)->minutes();
    artisan('orders:cancel-unpaid');

    Orders::pay($placed->charge);

    $order = Orders::find($placed->order->id);
    expect($order->isPaidAfterCancelled())->toBeTrue()
        ->and($order->isWaitingForStockDecision())->toBeFalse()
        ->and($order->nextFulfillmentStatus())->toBeNull()
        ->and(Orders::onHand($order))->toBe(10);
    Outbox::assertPublishedTimes(OrderPaidWithoutStock::class, 1);
});

test('paid, card and counter orders are left alone', function (): void {
    $paid = Orders::paid();
    $card = Orders::site(PaymentMethod::CreditCard)->order->id;
    $counter = Order::factory()->create(['channel' => 'pos']);

    travel(2)->days();
    artisan('orders:cancel-unpaid');

    expect(Order::query()->whereKey([$paid->id, $card, $counter->id])->whereNotNull('cancelled_at')->count())->toBe(0);
});

test('an order left without a charge is cancelled at the same time and gives the stock back', function (): void {
    $order = Orders::find(Orders::site()->order->id);
    Payment::query()->where('order_id', $order->id)->delete();

    travel(39)->minutes();
    artisan('orders:cancel-unpaid');
    expect(Orders::find($order->id)->cancelled_at)->toBeNull();

    travel(1)->minutes();
    artisan('orders:cancel-unpaid');

    expect(Orders::find($order->id)->cancelled_at)->not->toBeNull()
        ->and(Stock::availability($order->items->firstOrFail()->product_id)->available)->toBe(10)
        ->and($order->statusHistories()->where('to_status', 'cancelled')->sole()->note)->toBe('Prazo para pagar encerrado, sem cobrança criada');
});

test('a counter order is never cancelled for lack of payment, whatever its state', function (): void {
    $counter = Order::factory()->create(['channel' => 'pos', 'payment_status' => 'pending', 'paid_at' => null]);

    travel(2)->days();
    artisan('orders:cancel-unpaid');

    expect(resolve(CancelUnpaidOrder::class)->handle($counter->id))->toBeFalse()
        ->and($counter->refresh()->cancelled_at)->toBeNull();
});
