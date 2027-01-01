<?php

declare(strict_types=1);

use Vevey\Orders\Models\Order;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;

function statusOf(ChargeData $charge): PaymentStatus
{
    return Payment::query()->findOrFail($charge->paymentId)->status;
}

test('a payment at the counter cancels the open Pix of the same order, here and at the provider, and no other order is touched', function (): void {
    $orderId = Order::factory()->create()->id;
    $pix = Charges::pix($orderId, brl(5000));
    $otherOrder = Charges::pix(Order::factory()->create()->id, brl(5000));

    $cash = Charges::atTheCounter($orderId, brl(5000));

    expect(statusOf($pix))->toBe(PaymentStatus::Cancelled)
        ->and(Charges::gateway()->fetchCharge(Charges::providerId($pix))->status->isPending())->toBeFalse()
        ->and(statusOf($cash))->toBe(PaymentStatus::Paid)
        ->and(statusOf($otherOrder))->toBe(PaymentStatus::Pending);
});

test('a charge paid online cancels the other open one of the order', function (): void {
    $orderId = Order::factory()->create()->id;
    $card = Charges::card($orderId, brl(5000));
    Charges::paidPix($orderId, brl(5000));

    expect(statusOf($card))->toBe(PaymentStatus::Cancelled);
});

test('an open charge the customer had already paid is recorded paid, not cancelled', function (): void {
    $orderId = Order::factory()->create()->id;
    $pix = Charges::pix($orderId, brl(5000));
    Charges::gateway()->markAsPaid(Charges::providerId($pix));

    Charges::atTheCounter($orderId, brl(5000));

    expect(statusOf($pix))->toBe(PaymentStatus::Paid);
});
