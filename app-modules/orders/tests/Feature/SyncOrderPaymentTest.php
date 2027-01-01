<?php

declare(strict_types=1);

use Brick\Money\Money;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Actions\SyncOrderPayment;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\Actions\RefundPayment;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Shared\Models\OutboxMessage;
use Vevey\Shared\Tests\Support\Outbox;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

function giveBack(ChargeData $charge, Money $amount): void
{
    resolve(RefundPayment::class)->handle(new RefundPaymentData($charge->paymentId, $amount, 'teste'));
    Charges::deliverWebhook($charge, ['refund' => $amount->getMinorAmount()->toInt()]);
}

test('the confirmed Pix makes the order paid and takes its stock, once', function (): void {
    $placed = Orders::site();

    Orders::pay($placed->charge);
    resolve(SyncOrderPayment::class)->handle($placed->order->id);

    $order = Orders::find($placed->order->id);
    expect($order->payment_status->isPaid())->toBeTrue()
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->stock_taken_at)->not->toBeNull()
        ->and(Orders::onHand($order))->toBe(8)
        ->and(Stock::availability($order->items->firstOrFail()->product_id)->available)->toBe(8)
        ->and(OrderStatusHistory::query()->where('order_id', $order->id)->where('to_status', 'paid')->count())->toBe(1);
    Outbox::assertNotPublished(OrderPaidWithoutStock::class);
});

test('every message delivered again after a full refund leaves the order refunded, with one sale in the stock', function (): void {
    $placed = Orders::site();
    Orders::pay($placed->charge);
    giveBack($placed->charge, brl(2000));
    expect(Orders::find($placed->order->id)->payment_status->isRefunded())->toBeTrue();

    OutboxMessage::query()->update(['published_at' => null, 'next_attempt_at' => now()->subMinute()]);
    artisan('outbox:relay');

    $order = Orders::find($placed->order->id);
    expect($order->payment_status->isRefunded())->toBeTrue()
        ->and(Orders::onHand($order))->toBe(8)
        ->and(OutboxMessage::query()->whereNull('published_at')->count())->toBe(0);
});

test('a partial refund shows on the order', function (): void {
    $placed = Orders::site();
    Orders::pay($placed->charge);

    giveBack($placed->charge, brl(500));

    expect(Orders::find($placed->order->id)->payment_status->isPartiallyRefunded())->toBeTrue();
});

test('a confirmation after the reservation expired keeps the order paid, takes no stock and tells the owner once', function (): void {
    $placed = Orders::site();
    travel(41)->minutes();

    Orders::pay($placed->charge);
    resolve(SyncOrderPayment::class)->handle($placed->order->id);

    $order = Orders::find($placed->order->id);
    expect($order->payment_status->isPaid())->toBeTrue()
        ->and($order->stock_taken_at)->toBeNull()
        ->and($order->isWaitingForStockDecision())->toBeTrue()
        ->and(Orders::onHand($order))->toBe(10);
    Outbox::assertPublishedTimes(OrderPaidWithoutStock::class, 1);
    expect(OutboxMessage::query()->whereNull('published_at')->count())->toBe(0);
});

test('a confirmation between the expiry of the Pix and of the reservation still finds the stock', function (): void {
    $placed = Orders::site();
    travel(35)->minutes();

    Orders::pay($placed->charge);

    expect(Orders::onHand(Orders::find($placed->order->id)))->toBe(8);
});

test('an order paid and refunded before anyone looked lets its stock go and takes none', function (): void {
    $placed = Orders::site();
    Payment::query()->whereKey($placed->charge->paymentId)->update(['status' => PaymentStatus::Refunded, 'paid_at' => now()]);

    resolve(SyncOrderPayment::class)->handle($placed->order->id);

    $order = Orders::find($placed->order->id);
    expect($order->payment_status->isRefunded())->toBeTrue()
        ->and(Orders::onHand($order))->toBe(10)
        ->and(Stock::availability($order->items->firstOrFail()->product_id)->available)->toBe(10);
});

test('a declined card shows on the order and keeps the stock held for another try', function (): void {
    $placed = Orders::site(PaymentMethod::CreditCard);
    Charges::gateway()->markAsFailed(Charges::providerId($placed->charge));
    Charges::deliverWebhook($placed->charge);

    $order = Orders::find($placed->order->id);
    expect($order->payment_status->isFailed())->toBeTrue()
        ->and(Stock::availability($order->items->firstOrFail()->product_id)->available)->toBe(8);
});

test('a cancelled charge alone leaves the order waiting for payment', function (): void {
    $placed = Orders::site();

    resolve(CancelCharge::class)->handle($placed->charge->paymentId);

    expect(Orders::find($placed->order->id)->payment_status->isPending())->toBeTrue();
});

test('an order refunded in full takes no new payment', function (): void {
    $placed = Orders::site();
    Orders::pay($placed->charge);
    giveBack($placed->charge, brl(2000));

    expect(fn (): ChargeData => Charges::pix($placed->order->id, brl(2000)))->toThrow(OrderAlreadyPaid::class)
        ->and(fn (): ChargeData => Charges::atTheCounter($placed->order->id, brl(2000)))->toThrow(OrderAlreadyPaid::class);
});
