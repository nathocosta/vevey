<?php

declare(strict_types=1);

use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Actions\CancelOrderForBuyer;
use Vevey\Orders\Exceptions\CancellationRefused;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;

test('an unpaid order is cancelled once, with its Pix, and the stock goes back on sale', function (): void {
    $placed = Orders::site();
    $productId = Orders::find($placed->order->id)->items->firstOrFail()->product_id;
    expect(Stock::availability($productId)->available)->toBe(8);

    resolve(CancelOrderForBuyer::class)->handle($placed->order->id);
    resolve(CancelOrderForBuyer::class)->handle($placed->order->id);

    $order = Orders::find($placed->order->id);
    expect($order->cancelled_at)->not->toBeNull()
        ->and($order->fulfillment_status->isCancelled())->toBeTrue()
        ->and(Payment::query()->findOrFail($placed->charge->paymentId)->status)->toBe(PaymentStatus::Cancelled)
        ->and(Stock::availability($productId)->available)->toBe(10)
        ->and($order->statusHistories()->where('to_status', 'cancelled')->where('kind', 'fulfillment')->sole()->note)->toBe('Cancelado pelo cliente');
});

test('a Pix paid a moment before, whose notice did not arrive yet, keeps the order', function (): void {
    $placed = Orders::site();
    Charges::gateway()->markAsPaid(Charges::providerId($placed->charge));

    expect(fn () => resolve(CancelOrderForBuyer::class)->handle($placed->order->id))->toThrow(CancellationRefused::class);

    $order = Orders::find($placed->order->id);
    expect($order->cancelled_at)->toBeNull()
        ->and($order->payment_status->isPaid())->toBeTrue()
        ->and($order->stock_taken_at)->not->toBeNull();
});

test('with no answer from the provider the order is cancelled all the same', function (): void {
    $placed = Orders::site();
    Payment::query()->whereKey($placed->charge->paymentId)->update(['provider_id' => 'unknown']);

    resolve(CancelOrderForBuyer::class)->handle($placed->order->id);

    expect(Orders::find($placed->order->id)->cancelled_at)->not->toBeNull();
});

test('paid and counter orders are refused', function (): void {
    $paid = Orders::paid();
    $counter = Order::factory()->create(['channel' => 'pos']);

    foreach ([$paid, $counter] as $order) {
        expect(fn () => resolve(CancelOrderForBuyer::class)->handle($order->id))->toThrow(CancellationRefused::class)
            ->and(Orders::find($order->id)->cancelled_at)->toBeNull();
    }
});
