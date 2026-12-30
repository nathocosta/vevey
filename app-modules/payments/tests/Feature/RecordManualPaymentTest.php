<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vevey\Orders\Models\Order;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;

use function Pest\Laravel\assertDatabaseCount;

test('a counter payment is born paid, with no provider, and is announced like any other', function (PaymentMethod $method): void {
    Event::fake([PaymentConfirmed::class]);
    $order = Order::factory()->create()->id;

    $charge = Charges::atTheCounter($order, brl(1250), $method);

    $payment = Payment::query()->findOrFail($charge->paymentId);
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->provider)->toBe(PaymentProvider::Manual)
        ->and($payment->provider_id)->toBeNull()
        ->and($payment->method)->toBe($method)
        ->and($payment->paid_at)->not->toBeNull();
    Event::assertDispatched(PaymentConfirmed::class, fn (PaymentConfirmed $event): bool => $event->orderId === $order
        && $event->method === $method
        && $event->amount->isEqualTo(brl(1250)));
})->with(PaymentMethod::cases());

test('a counter payment must be of a positive amount', function (): void {
    expect(fn (): ChargeData => Charges::atTheCounter(Order::factory()->create()->id, brl(0)))->toThrow(InvalidArgumentException::class);

    assertDatabaseCount('payments', 0);
});

test('an order already paid is not paid again at the counter, so a double click announces one payment', function (bool $paidOnline): void {
    Event::fake([PaymentConfirmed::class]);
    $order = Order::factory()->create()->id;
    $paidOnline ? Charges::paidPix($order, brl(1250)) : Charges::atTheCounter($order, brl(1250));

    expect(fn (): ChargeData => Charges::atTheCounter($order, brl(1250)))->toThrow(OrderAlreadyPaid::class);
    assertDatabaseCount('payments', 1);
})->with(['paid at the counter' => false, 'paid online' => true]);
