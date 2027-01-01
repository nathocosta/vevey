<?php

declare(strict_types=1);

use App\Models\User;
use Brick\Money\Money;
use Illuminate\Support\Facades\Log;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\Actions\RefundPayment;
use Vevey\Payments\Actions\SyncPaymentWithProvider;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\RefundData;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentRefunded;
use Vevey\Payments\Exceptions\AmountIsNotPositive;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Exceptions\PaymentNotRefundable;
use Vevey\Payments\Exceptions\RefundRefused;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Payments\Tests\Support\ForwardingGateway;
use Vevey\Shared\Tests\Support\Outbox;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\travel;

function refund(string $paymentId, int $cents, ?string $reason = null, ?string $userId = null): RefundData
{
    return resolve(RefundPayment::class)->handle(new RefundPaymentData(paymentId: $paymentId, amount: brl($cents), reason: $reason, userId: $userId));
}

test('a partial refund, then the rest, leaves the payment partially and then fully refunded', function (): void {
    $order = Order::factory()->create()->id;
    $payment = Charges::paidPix($order, brl(10000));
    $owner = User::factory()->create()->id;

    $first = refund($payment->id, 3000, 'Um item chegou amassado', $owner);

    expect($first->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::PartiallyRefunded);
    $row = PaymentRefund::query()->findOrFail($first->refundId);
    expect($row->reason)->toBe('Um item chegou amassado')
        ->and($row->user_id)->toBe($owner)
        ->and($row->provider_refund_id)->not->toBeNull()
        ->and($row->refunded_at)->not->toBeNull();

    refund($payment->id, 7000);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    Outbox::assertPublished(PaymentRefunded::class, fn (PaymentRefunded $event): bool => $event->amount->isEqualTo(brl(3000))
        && $event->totalRefunded->isEqualTo(brl(3000)) && ! $event->isFullyRefunded && $event->orderId === $order);
    Outbox::assertPublished(PaymentRefunded::class, fn (PaymentRefunded $event): bool => $event->amount->isEqualTo(brl(7000))
        && $event->totalRefunded->isEqualTo(brl(10000)) && $event->isFullyRefunded);
});

test('a refund of nothing is refused', function (): void {
    $payment = Payment::factory()->create(['order_id' => Order::factory()->create()->id]);

    expect(fn (): RefundData => refund($payment->id, 0))->toThrow(AmountIsNotPositive::class);
});

test('more than is left to refund, or a payment never paid, is refused and nothing is written', function (Closure $makePayment, int $cents): void {
    $payment = $makePayment(Order::factory()->create()->id);

    expect(fn (): RefundData => refund($payment->id, $cents))->toThrow(PaymentNotRefundable::class);

    expect(PaymentRefund::query()->where('payment_id', $payment->id)->where('amount_cents', $cents)->exists())->toBeFalse();
})->with([
    'over the amount' => [fn (string $order): Payment => Charges::paidPix($order, brl(5000)), 5001],
    'pending charge' => [fn (string $order): Payment => Payment::query()->findOrFail(Charges::pix($order, brl(5000))->paymentId), 100],
    'over what is left' => [function (string $order): Payment {
        $payment = Charges::paidPix($order, brl(5000));
        refund($payment->id, 4000);

        return $payment;
    }, 1001],
]);

test('a refund still running at the provider counts against what can be refunded, but not as refunded', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->holdRefunds();

    $refund = refund($payment->id, 5000);

    expect($refund->status)->toBe(PaymentRefundStatus::Pending)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid);
    expect(fn (): RefundData => refund($payment->id, 1))->toThrow(PaymentNotRefundable::class);
    Outbox::assertNotPublished(PaymentRefunded::class);

    $row = PaymentRefund::query()->findOrFail($refund->refundId);
    Charges::gateway()->settleRefund((string) $payment->provider_id, (string) $row->provider_refund_id, PaymentRefundStatus::Succeeded);
    resolve(SyncPaymentWithProvider::class)->handle($payment->id);

    expect($row->refresh()->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    Outbox::assertPublishedTimes(PaymentRefunded::class, 1);
});

test('a refund the provider fails frees the amount again', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->holdRefunds();
    $refund = PaymentRefund::query()->findOrFail(refund($payment->id, 5000)->refundId);

    Charges::gateway()->settleRefund((string) $payment->provider_id, (string) $refund->provider_refund_id, PaymentRefundStatus::Failed);
    resolve(SyncPaymentWithProvider::class)->handle($payment->id);

    expect($refund->refresh()->status)->toBe(PaymentRefundStatus::Failed)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Paid)
        ->and($payment->refundableAmount()->isEqualTo(brl(5000)))->toBeTrue();
});

test('a refund made at the provider outside the system is brought in with no user', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->refund((string) $payment->provider_id, brl(2000), 'made-in-the-provider-dashboard');

    resolve(SyncPaymentWithProvider::class)->handle($payment->id);

    $refund = PaymentRefund::query()->where('payment_id', $payment->id)->sole();
    expect($refund->user_id)->toBeNull()
        ->and($refund->amount_cents->isEqualTo(brl(2000)))->toBeTrue()
        ->and($payment->refresh()->status)->toBe(PaymentStatus::PartiallyRefunded);
});

test('when the provider errors on a refund that it did make, asking it records the refund as succeeded', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function refund(string $providerId, Money $amount, string $reference): string
        {
            $this->inner->refund($providerId, $amount, $reference);

            throw new RuntimeException('Timed out after the provider refunded.');
        }
    });

    refund($payment->id, 1500);

    $refund = PaymentRefund::query()->where('payment_id', $payment->id)->sole();
    expect($refund->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::PartiallyRefunded);
});

test('a counter payment is refunded by hand and succeeds at once', function (): void {
    $charge = Charges::atTheCounter(Order::factory()->create()->id, brl(3000));

    $refund = refund($charge->paymentId, 3000);

    expect($refund->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Refunded);
    Outbox::assertPublished(PaymentRefunded::class);
    assertDatabaseCount('payment_refunds', 1);
});

test('a refund whose request timed out stays pending, blocks a second refund and is sent again with the same id', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $down = true;

        public function refund(string $providerId, Money $amount, string $reference): string
        {
            throw_if($this->down, RuntimeException::class, 'Timed out.');

            return $this->inner->refund($providerId, $amount, $reference);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    $first = refund($payment->id, 5000);
    expect($first->status)->toBe(PaymentRefundStatus::Pending);
    expect(fn (): RefundData => refund($payment->id, 5000))->toThrow(PaymentNotRefundable::class);

    $gateway->down = false;
    travel(6)->minutes();
    artisan('payments:reconcile');

    expect(PaymentRefund::query()->findOrFail($first->refundId)->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and(Charges::gateway()->fetchCharge((string) $payment->provider_id)->refunds)->toHaveCount(1);
});

test('when the refund request and the query after it both fail, the refund is returned pending and no error goes back', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function refund(string $providerId, Money $amount, string $reference): string
        {
            throw new RuntimeException('Refund timed out.');
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw new RuntimeException('Provider down.');
        }
    });

    expect(refund($payment->id, 1000)->status)->toBe(PaymentRefundStatus::Pending);
});

test('a payment of another provider is never refunded or cancelled through the bound one', function (string $action): void {
    $order = Order::factory()->create()->id;
    $payment = $action === 'refund' ? Charges::paidPix($order, brl(5000)) : Payment::query()->findOrFail(Charges::pix($order, brl(5000))->paymentId);
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function provider(): PaymentProvider
        {
            return PaymentProvider::Manual;
        }

        public function refund(string $providerId, Money $amount, string $reference): string
        {
            throw new RuntimeException('Refunded at the wrong provider.');
        }

        public function cancelCharge(string $providerId): void
        {
            throw new RuntimeException('Cancelled at the wrong provider.');
        }
    });

    $call = $action === 'refund'
        ? fn (): RefundData => refund($payment->id, 1000)
        : fn (): ChargeData => resolve(CancelCharge::class)->handle($payment->id);

    expect($call)->toThrow(GatewayMismatch::class);
    assertDatabaseCount('payment_refunds', 0);
})->with(['refund', 'cancel']);

/*
 * Once the provider accepted the refund, an error would make the attendant refund again with a new id.
 */
test('a refund the provider accepted is returned, not an error, when the query right after fails', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw new RuntimeException('Provider down.');
        }
    });

    $refund = refund($payment->id, 2000);

    expect($refund->status)->toBe(PaymentRefundStatus::Pending)
        ->and(PaymentRefund::query()->findOrFail($refund->refundId)->provider_refund_id)->not->toBeNull();
});

/*
 * Decided 2026-12-30: a refund's status only comes from the provider. The provider made the refund but lists it late:
 * the passing of time never fails it, so the amount stays blocked and nothing is refunded twice.
 */
test('a refund the provider made but lists only later is never failed by the passing of time', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(10000));
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $hidden = true;

        public bool $loseAnswer = true;

        public function refund(string $providerId, Money $amount, string $reference): string
        {
            $id = $this->inner->refund($providerId, $amount, $reference);
            throw_if($this->loseAnswer, RuntimeException::class, 'Timed out.');

            return $id;
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            $charge = $this->inner->fetchCharge($providerId);

            return $this->hidden ? new ProviderChargeData($charge->providerId, $charge->status, $charge->pixCode, $charge->expiresAt, $charge->paidAt) : $charge;
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    $first = refund($payment->id, 10000);
    $gateway->loseAnswer = false;
    travel(11)->minutes();
    artisan('payments:reconcile');

    expect(PaymentRefund::query()->findOrFail($first->refundId)->status)->toBe(PaymentRefundStatus::Pending);
    expect(fn (): RefundData => refund($payment->id, 10000))->toThrow(PaymentNotRefundable::class);

    $gateway->hidden = false;
    travel(6)->minutes();
    artisan('payments:reconcile');

    expect(PaymentRefund::query()->findOrFail($first->refundId)->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and(Charges::gateway()->fetchCharge((string) $payment->provider_id)->refunds)->toHaveCount(1);
});

test('a refund the provider refuses is failed and frees the amount', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function refund(string $providerId, Money $amount, string $reference): string
        {
            throw new RefundRefused(PaymentProvider::Fake, 'Not enough balance.');
        }
    });

    expect(refund($payment->id, 5000)->status)->toBe(PaymentRefundStatus::Failed)
        ->and($payment->refresh()->refundableAmount()->isEqualTo(brl(5000)))->toBeTrue();
});

test('without idempotency at the provider a refund with no answer is not sent again, and is raised once for a person', function (): void {
    $log = Log::spy();
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public int $calls = 0;

        public function supportsIdempotency(): bool
        {
            return false;
        }

        public function refund(string $providerId, Money $amount, string $reference): string
        {
            ++$this->calls;

            throw new RuntimeException('Timed out.');
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    refund($payment->id, 5000);

    foreach ([6, 30, 30, 5] as $minutes) {
        travel($minutes)->minutes();
        artisan('payments:reconcile');
    }

    expect($gateway->calls)->toBe(1);
    $log->shouldHaveReceived('error')->withArgs(fn (string $message): bool => str_contains($message, 'no answer'))->once();
});

/*
 * If the process dies between writing the refund and calling the provider, the refund must still be sent by the
 * sweep: it is written already due.
 */
test('a refund is written already due for the sweep, before the provider is called', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $writtenDue = false;

        public function refund(string $providerId, Money $amount, string $reference): string
        {
            $this->writtenDue = PaymentRefund::query()->whereKey($reference)->whereNotNull('next_attempt_at')->exists();

            return $this->inner->refund($providerId, $amount, $reference);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    refund($payment->id, 5000);

    expect($gateway->writtenDue)->toBeTrue();
});

test('a refund written but never sent is sent by the sweep', function (): void {
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    $refund = PaymentRefund::factory()->create([
        'payment_id' => $payment->id,
        'amount_cents' => brl(5000),
        'status' => PaymentRefundStatus::Pending,
        'next_attempt_at' => now()->addMinute(),
    ]);

    travel(2)->minutes();
    artisan('payments:reconcile');

    expect($refund->refresh()->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
});

test('a refund the provider took but keeps pending past the week is raised once for a person', function (): void {
    $log = Log::spy();
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->holdRefunds();
    refund($payment->id, 5000);

    foreach ([60 * 24 * 7 + 1, 10] as $minutes) {
        travel($minutes)->minutes();
        artisan('payments:reconcile');
    }

    $log->shouldHaveReceived('error')->withArgs(fn (string $message): bool => str_contains($message, 'Refund still pending at the provider'))->once();
});

test('without a provider bound, as in production with only the counter, a counter sale can still be refunded', function (): void {
    $charge = Charges::atTheCounter(Order::factory()->create()->id, brl(2000));
    app()->offsetUnset(PaymentGateway::class);

    expect(refund($charge->paymentId, 2000)->status)->toBe(PaymentRefundStatus::Succeeded);
});

test('a payment whose paid notice was lost is asked about before a refund is refused', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    expect(refund($charge->paymentId, 5000)->status)->toBe(PaymentRefundStatus::Succeeded);
});
