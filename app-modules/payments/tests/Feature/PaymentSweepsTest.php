<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\PendingCommand;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\RefundPayment;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Enums\ProviderChargeStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentRefunded;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Jobs\ProcessPaymentEventJob;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Payments\Tests\Support\ForwardingGateway;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

/**
 * The pending command to assert on, while console output is mocked.
 *
 * @param  array<string, string>  $arguments
 */
function paymentsCommand(string $command, array $arguments = []): PendingCommand
{
    $pending = artisan($command, $arguments);
    throw_unless($pending instanceof PendingCommand, LogicException::class, 'Console output is not mocked.');

    return $pending;
}

test('an overdue charge whose expiry was never announced is expired after asking the provider', function (): void {
    Event::fake([PaymentExpired::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    travel(33)->minutes();

    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Expired);
    Event::assertDispatched(PaymentExpired::class);
});

test('an overdue charge the provider says was paid is recorded paid, recovering a lost webhook', function (): void {
    Event::fake([PaymentConfirmed::class, PaymentExpired::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));
    travel(33)->minutes();

    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
    Event::assertDispatched(PaymentConfirmed::class);
    Event::assertNotDispatched(PaymentExpired::class);
});

test('the sweep leaves alone charges within their expiry and its grace', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    travel(31)->minutes();

    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
});

test('the sweep never expires a charge the provider still says is pending, and raises the alarm late', function (int $minutesLate, ?string $level): void {
    $log = Log::spy();
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function fetchCharge(string $providerId): ProviderChargeData
        {
            $charge = $this->inner->fetchCharge($providerId);

            return new ProviderChargeData(providerId: $providerId, status: ProviderChargeStatus::Pending, expiresAt: $charge->expiresAt);
        }
    });
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));
    travel(30 + $minutesLate)->minutes();

    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
    if ($level === null) {
        $log->shouldNotHaveReceived('warning');
        $log->shouldNotHaveReceived('error');
    } else {
        $log->shouldHaveReceived($level)->withArgs(fn (string $message): bool => str_contains($message, 'still pending'))->once();
    }
})->with([
    'just late, quietly' => [5, null],
    'an hour late' => [61, 'error'],
]);

test('a provider error on one overdue charge does not stop the others', function (): void {
    $broken = Charges::pix(Order::factory()->create()->id, brl(2000));
    $fine = Charges::pix(Order::factory()->create()->id, brl(3000));
    $brokenProviderId = Charges::providerId($broken);
    app()->instance(PaymentGateway::class, new class(Charges::gateway(), $brokenProviderId) extends ForwardingGateway
    {
        public function __construct(FakePaymentGateway $inner, private readonly string $broken)
        {
            parent::__construct($inner);
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw_if($providerId === $this->broken, RuntimeException::class, 'Provider down.');

            return $this->inner->fetchCharge($providerId);
        }
    });
    travel(33)->minutes();

    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($broken->paymentId)->status)->toBe(PaymentStatus::Pending)
        ->and(Payment::query()->findOrFail($fine->paymentId)->status)->toBe(PaymentStatus::Expired);
});

test('webhooks stored but never processed are queued again after a while', function (): void {
    Queue::fake();
    $stuck = PaymentEvent::factory()->create(['created_at' => now()->subMinutes(11)]);
    PaymentEvent::factory()->create(['created_at' => now()->subMinutes(2)]);
    PaymentEvent::factory()->processed()->create(['created_at' => now()->subHour()]);

    paymentsCommand('payments:retry-stuck-events')->assertSuccessful();

    Queue::assertPushed(ProcessPaymentEventJob::class, 1);
    Queue::assertPushed(ProcessPaymentEventJob::class, fn (ProcessPaymentEventJob $job): bool => $job->paymentEventId === $stuck->id);
});

test('both sweeps run every five minutes, on one server, never overlapping', function (string $command): void {
    $scheduled = collect(resolve(Schedule::class)->events())
        ->first(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, $command));

    expect($scheduled?->expression)->toBe('*/5 * * * *')
        ->and($scheduled?->withoutOverlapping)->toBeTrue()
        ->and($scheduled?->onOneServer)->toBeTrue();
})->with(['payments:reconcile', 'payments:retry-stuck-events']);

test('in development a fake charge can be paid through the same path as a real webhook', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));

    paymentsCommand('payments:fake-pay', ['payment' => $charge->paymentId])->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
    expect(PaymentEvent::query()->sole()->processed_at)->not->toBeNull();
    Event::assertDispatched(PaymentConfirmed::class);
});

test('a card charge with no expiry whose notice never came is asked about after a while', function (bool $paidAtTheProvider, int $minutes, PaymentStatus $status): void {
    $charge = Charges::card(Order::factory()->create()->id, brl(8000));
    if ($paidAtTheProvider) {
        Charges::gateway()->markAsPaid(Charges::providerId($charge));
    }

    travel($minutes)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe($status);
})->with([
    'paid, notice lost' => [true, 16, PaymentStatus::Paid],
    'paid, too early to ask' => [true, 10, PaymentStatus::Pending],
    'still with the bank' => [false, 16, PaymentStatus::Pending],
]);

test('webhooks stuck for too long are no longer queued again, so a permanent error does not loop forever', function (): void {
    Queue::fake();
    Log::spy();
    PaymentEvent::factory()->create(['created_at' => now()->subHours(3)]);

    paymentsCommand('payments:retry-stuck-events')->assertSuccessful();

    Queue::assertNothingPushed();
});

test('a refund still running at the provider is asked about by the sweep, as its notice may never come', function (): void {
    Event::fake([PaymentRefunded::class]);
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->holdRefunds();
    $refund = resolve(RefundPayment::class)->handle(new RefundPaymentData($payment->id, brl(5000)));
    $stored = PaymentRefund::query()->findOrFail($refund->refundId);
    Charges::gateway()->settleRefund((string) $payment->provider_id, (string) $stored->provider_refund_id, PaymentRefundStatus::Succeeded);

    travel(6)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect($stored->refresh()->status)->toBe(PaymentRefundStatus::Succeeded)
        ->and($payment->refresh()->status)->toBe(PaymentStatus::Refunded);
    Event::assertDispatched(PaymentRefunded::class);
});

test('a charge the provider keeps open raises the alarm once, and is no longer asked about after a day', function (): void {
    $log = Log::spy();
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public int $asked = 0;

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            ++$this->asked;

            return $this->inner->fetchCharge($providerId);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    Charges::card(Order::factory()->create()->id, brl(8000));

    travel(75)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();
    travel(5)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();
    travel(5)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();

    $log->shouldHaveReceived('error')->withArgs(fn (string $message): bool => str_contains($message, 'still pending'))->once();

    $gateway->asked = 0;
    travel(25)->hours();
    paymentsCommand('payments:reconcile')->assertSuccessful();

    expect($gateway->asked)->toBe(0);
});

test('webhooks left unprocessed after the retries are logged once each, not on every run', function (): void {
    Queue::fake();
    $log = Log::spy();
    PaymentEvent::factory()->create(['created_at' => now()->subHours(2)->subMinutes(3)]);

    paymentsCommand('payments:retry-stuck-events')->assertSuccessful();
    travel(5)->minutes();
    paymentsCommand('payments:retry-stuck-events')->assertSuccessful();

    $log->shouldHaveReceived('error')->once();
});

test('the fake payment command refuses a status it does not know and sends nothing', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(2000));

    paymentsCommand('payments:fake-pay', ['payment' => $charge->paymentId, '--status' => 'paidd'])->assertFailed();

    expect(PaymentEvent::query()->count())->toBe(0);
});

test('without a provider bound, as in production before an integration, the overdue sweep does nothing and does not fail', function (): void {
    app()->offsetUnset(PaymentGateway::class);

    paymentsCommand('payments:reconcile')->assertSuccessful();
});

test('a webhook job waits for its charge by time, not by a count of tries that each wait would use up', function (): void {
    $job = new ProcessPaymentEventJob('any');

    expect($job->retryUntil()->getTimestamp())->toBeGreaterThan(now()->addHour()->getTimestamp());
});

test('a webhook already queued is not queued again while its job is alive, waiting for its charge', function (): void {
    Queue::fake();
    $event = PaymentEvent::factory()->create(['created_at' => now()->subMinutes(11)]);
    dispatch(new ProcessPaymentEventJob($event->id));

    paymentsCommand('payments:retry-stuck-events')->assertSuccessful();

    Queue::assertPushed(ProcessPaymentEventJob::class, 1);
});

test('the sweep only asks the bound provider, so charges of a provider no longer bound raise no warning every run', function (): void {
    $log = Log::spy();
    $payment = Charges::paidPix(Order::factory()->create()->id, brl(5000));
    Charges::gateway()->holdRefunds();
    resolve(RefundPayment::class)->handle(new RefundPaymentData($payment->id, brl(1000)));
    Charges::pix(Order::factory()->create()->id, brl(2000));
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function provider(): PaymentProvider
        {
            return PaymentProvider::Manual;
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw new RuntimeException('Asked the wrong provider.');
        }
    });

    travel(33)->minutes();
    paymentsCommand('payments:reconcile')->assertSuccessful();

    $log->shouldNotHaveReceived('warning');
});
