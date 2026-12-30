<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\SyncPaymentWithProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;

use function Pest\Laravel\travel;

test('a pending charge follows what the provider says, announcing each outcome', function (string $outcome, PaymentStatus $status, string $event): void {
    Event::fake([PaymentConfirmed::class, PaymentFailed::class, PaymentExpired::class, PaymentCancelled::class]);
    $order = Order::factory()->create()->id;
    $charge = Charges::pix($order, brl(2500));
    $providerId = Charges::providerId($charge);

    match ($outcome) {
        'paid' => Charges::gateway()->markAsPaid($providerId),
        'failed' => Charges::gateway()->markAsFailed($providerId),
        'expired' => Charges::gateway()->markAsExpired($providerId),
        'cancelled' => Charges::gateway()->cancelCharge($providerId),
        default => throw new LogicException("Unknown outcome {$outcome}."),
    };

    $synced = resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId);

    expect($synced->status)->toBe($status)
        ->and(Payment::query()->findOrFail($charge->paymentId)->status)->toBe($status);
    Event::assertDispatched($event, fn (PaymentConfirmed|PaymentFailed|PaymentExpired|PaymentCancelled $dispatched): bool => $dispatched->paymentId === $charge->paymentId && $dispatched->orderId === $order);
})->with([
    'paid' => ['paid', PaymentStatus::Paid, PaymentConfirmed::class],
    'declined' => ['failed', PaymentStatus::Failed, PaymentFailed::class],
    'expired' => ['expired', PaymentStatus::Expired, PaymentExpired::class],
    'cancelled' => ['cancelled', PaymentStatus::Cancelled, PaymentCancelled::class],
]);

test('asking again when nothing changed announces nothing', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2500));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId);
    resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId);

    Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
});

/*
 * Decided 2026-12-20: the provider is the truth even after the charge closed here. The money came in.
 */
test('a declined, expired or cancelled charge that the provider says was paid is recorded paid and announced', function (PaymentStatus $closed): void {
    Event::fake([PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2500));
    Payment::query()->whereKey($charge->paymentId)->update(['status' => $closed]);
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    expect(resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
    Event::assertDispatched(PaymentConfirmed::class);
})->with([PaymentStatus::Failed, PaymentStatus::Expired, PaymentStatus::Cancelled]);

test('an answer the status cannot follow is ignored, so an old answer never undoes a newer one', function (): void {
    Event::fake([PaymentExpired::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2500));
    Payment::query()->whereKey($charge->paymentId)->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    Charges::gateway()->markAsExpired(Charges::providerId($charge));

    expect(resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
    Event::assertNotDispatched(PaymentExpired::class);
});

test('the fake provider reports a pending charge past its expiry as expired', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(2500));
    travel(31)->minutes();

    expect(resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Expired);
});

test('a counter payment has no provider to ask and stays as it is', function (): void {
    $charge = Charges::atTheCounter(Order::factory()->create()->id, brl(900));

    expect(resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
});

test('nothing is announced when the transaction around the change rolls back', function (): void {
    $announced = [];
    Event::listen(PaymentConfirmed::class, function (PaymentConfirmed $event) use (&$announced): void {
        $announced[] = $event->paymentId;
    });
    $charge = Charges::pix(Order::factory()->create()->id, brl(2500));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    try {
        DB::transaction(function () use ($charge): void {
            resolve(SyncPaymentWithProvider::class)->handle($charge->paymentId);

            throw new RuntimeException('Rolled back.');
        });
    } catch (RuntimeException) {
    }

    expect($announced)->toBe([])
        ->and(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
});
