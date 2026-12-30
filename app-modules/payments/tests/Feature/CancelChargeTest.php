<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Payments\Tests\Support\ForwardingGateway;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

test('cancelling an open charge stops it at the provider and records it cancelled', function (): void {
    Event::fake([PaymentCancelled::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Cancelled);

    Event::assertDispatched(PaymentCancelled::class, fn (PaymentCancelled $event): bool => $event->paymentId === $charge->paymentId);
});

test('a charge the customer paid just before the cancellation is recorded paid', function (): void {
    Event::fake([PaymentCancelled::class, PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);

    Event::assertDispatched(PaymentConfirmed::class);
    Event::assertNotDispatched(PaymentCancelled::class);
});

test('a provider that cannot cancel leaves the charge pending, to close when it expires', function (bool $throws): void {
    app()->instance(PaymentGateway::class, new class(Charges::gateway(), $throws) extends ForwardingGateway
    {
        public function __construct(FakePaymentGateway $inner, private readonly bool $throws)
        {
            parent::__construct($inner);
        }

        public function cancelCharge(string $providerId): void
        {
            throw_if($this->throws, RuntimeException::class, 'Not supported.');
        }
    });
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
})->with(['does nothing' => false, 'errors' => true]);

test('a charge that is no longer pending is left as it is', function (): void {
    $charge = Charges::atTheCounter(Order::factory()->create()->id, brl(2000));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
});

test('a cancellation the provider accepted returns no error when the query after it fails', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw new RuntimeException('Provider down.');
        }
    });

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
});

/*
 * A charge with no answer may exist at the provider. Cancelling it must not leave it to be opened later by the sweep,
 * payable, for an order already cancelled.
 */
test('cancelling a charge with no answer yet finds it at the provider by our id and cancels it', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $loseAnswer = true;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $charge = $this->inner->createCharge($data);
            throw_if($this->loseAnswer, RuntimeException::class, 'Timed out.');

            return $charge;
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    $gateway->loseAnswer = false;

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Cancelled);
});

test('a charge cancelled while the provider is down is cancelled by the sweep as soon as it opens', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $down = true;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw_if($this->down, RuntimeException::class, 'Timed out.');

            return $this->inner->createCharge($data);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Pending);

    $gateway->down = false;
    travel(2)->minutes();
    artisan('payments:reconcile');

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Cancelled)
        ->and(Charges::gateway()->fetchCharge(Charges::providerId($charge))->status->isCancelled())->toBeTrue();
});

test('a card charge whose cancellation failed is cancelled again by the sweep, as a card never expires', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $down = true;

        public function cancelCharge(string $providerId): void
        {
            throw_if($this->down, RuntimeException::class, 'Timed out.');
            $this->inner->cancelCharge($providerId);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $charge = Charges::card(Order::factory()->create()->id, brl(8000));

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Pending);

    $gateway->down = false;
    travel(5)->minutes();
    artisan('payments:reconcile');

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Cancelled);
});

test('without a provider bound, as in production with only the counter, a counter payment can still be cancelled', function (): void {
    $charge = Charges::atTheCounter(Order::factory()->create()->id, brl(2000));
    app()->offsetUnset(PaymentGateway::class);

    expect(resolve(CancelCharge::class)->handle($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
});
