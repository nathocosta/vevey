<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\CreateCharge;
use Vevey\Payments\Actions\SyncPaymentWithProvider;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\CreateChargeData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Enums\ProviderChargeStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Exceptions\ChargeRefused;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Tests\Support\Charges;
use Vevey\Payments\Tests\Support\ForwardingGateway;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\travel;

test('a Pix charge is recorded pending with what the customer needs to pay it', function (): void {
    freezeSecond();
    $order = Order::factory()->create()->id;
    $expiresAt = CarbonImmutable::now()->addMinutes(30);

    $charge = Charges::pix($order, brl(4590), $expiresAt);

    $payment = Payment::query()->findOrFail($charge->paymentId);
    expect($charge->status)->toBe(PaymentStatus::Pending)
        ->and($charge->orderId)->toBe($order)
        ->and($charge->pixCode)->not->toBeNull()
        ->and($charge->expiresAt?->equalTo($expiresAt))->toBeTrue()
        ->and($payment->provider)->toBe(PaymentProvider::Fake)
        ->and($payment->provider_id)->toBe(Charges::providerId($charge))
        ->and($payment->pix_code)->toBe($charge->pixCode)
        ->and($payment->amount_cents->isEqualTo(brl(4590)))->toBeTrue()
        ->and($payment->paid_at)->toBeNull();
});

test('an order can have many charges, as when a Pix expires and another is generated', function (): void {
    $order = Order::factory()->create()->id;

    $first = Charges::pix($order, brl(1000));
    Charges::gateway()->markAsExpired(Charges::providerId($first));
    resolve(SyncPaymentWithProvider::class)->handle($first->paymentId);
    Charges::pix($order, brl(1000));

    expect(Payment::query()->where('order_id', $order)->count())->toBe(2);
});

test('a provider cannot charge cash or debit card, a zero amount or an expiry in the past', function (CreateChargeData $data): void {
    expect(fn () => resolve(CreateCharge::class)->handle($data))->toThrow(InvalidArgumentException::class);

    assertDatabaseCount('payments', 0);
})->with([
    'cash' => fn (): CreateChargeData => new CreateChargeData(Order::factory()->create()->id, brl(1000), PaymentMethod::Cash),
    'debit card, only at the counter' => fn (): CreateChargeData => new CreateChargeData(Order::factory()->create()->id, brl(1000), PaymentMethod::DebitCard),
    'zero' => fn (): CreateChargeData => new CreateChargeData(Order::factory()->create()->id, brl(0), PaymentMethod::Pix),
    'expired' => fn (): CreateChargeData => new CreateChargeData(Order::factory()->create()->id, brl(1000), PaymentMethod::Pix, CarbonImmutable::now()->subMinute()),
    'pix without expiry' => fn (): CreateChargeData => new CreateChargeData(Order::factory()->create()->id, brl(1000), PaymentMethod::Pix),
]);

test('a provider that cannot be reached leaves the charge pending with no provider id, for the sweep, and no error', function (): void {
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw new RuntimeException('Provider down.');
        }
    });

    $charge = Charges::pix(Order::factory()->create()->id, brl(1000));

    $payment = Payment::query()->sole();
    expect($charge->status)->toBe(PaymentStatus::Pending)
        ->and($charge->pixCode)->toBeNull()
        ->and($payment->provider_id)->toBeNull()
        ->and($payment->provider)->toBe(PaymentProvider::Fake);
});

/*
 * Golden rule: a card approved on the spot is still recorded from the provider's answer to a query, never from the
 * answer to the creation.
 */
test('a charge the provider says is already paid is confirmed only by asking the provider', function (ProviderChargeStatus $fetched, PaymentStatus $recorded): void {
    Event::fake([PaymentConfirmed::class]);
    $fake = Charges::gateway();
    app()->instance(PaymentGateway::class, new class($fake, $fetched) extends ForwardingGateway
    {
        public function __construct(FakePaymentGateway $inner, private readonly ProviderChargeStatus $fetched)
        {
            parent::__construct($inner);
        }

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $charge = $this->inner->createCharge($data);

            return new ProviderChargeData(providerId: $charge->providerId, status: ProviderChargeStatus::Paid);
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            if ($this->fetched->isPaid()) {
                $this->inner->markAsPaid($providerId);
            }

            return $this->inner->fetchCharge($providerId);
        }
    });

    $charge = resolve(CreateCharge::class)->handle(new CreateChargeData(Order::factory()->create()->id, brl(8000), PaymentMethod::CreditCard));

    expect($charge->status)->toBe($recorded);
    Event::assertDispatchedTimes(PaymentConfirmed::class, $recorded->isPaid() ? 1 : 0);
})->with([
    'the query confirms it' => [ProviderChargeStatus::Paid, PaymentStatus::Paid],
    'the query says pending' => [ProviderChargeStatus::Pending, PaymentStatus::Pending],
]);

/*
 * The card is charged when the provider approves it on creation. If the query right after fails, an error would make
 * the order offer another try (charging twice) or roll back the row the webhook needs: the charge is kept pending and
 * the sweep asks again.
 */
test('a card approved on creation is kept pending when the query right after fails, and the sweep confirms it', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $down = true;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $charge = $this->inner->createCharge($data);
            $this->inner->markAsPaid($charge->providerId);

            return $this->inner->fetchCharge($charge->providerId);
        }

        public function fetchCharge(string $providerId): ProviderChargeData
        {
            throw_if($this->down, RuntimeException::class, 'Provider down.');

            return $this->inner->fetchCharge($providerId);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    $charge = resolve(CreateCharge::class)->handle(new CreateChargeData(Order::factory()->create()->id, brl(8000), PaymentMethod::CreditCard));

    expect($charge->status)->toBe(PaymentStatus::Pending);
    Event::assertNotDispatched(PaymentConfirmed::class);

    $gateway->down = false;
    travel(16)->minutes();
    artisan('payments:reconcile');

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Paid);
    Event::assertDispatched(PaymentConfirmed::class);
});

/*
 * Decided 2026-12-30: our database first, then the provider. The row is committed before the call, so a charge that
 * exists at the provider always has a row of ours pointing at it.
 */
test('the charge is recorded before the provider is called, with our id as the key', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $recordedFirst = false;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $this->recordedFirst = Payment::query()->whereKey($data->paymentId)->whereNull('provider_id')->exists();

            return $this->inner->createCharge($data);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    $charge = Charges::pix(Order::factory()->create()->id, brl(1000));

    expect($gateway->recordedFirst)->toBeTrue()
        ->and(Charges::providerId($charge))->not->toBe('');
});

test('a charge whose answer was lost is resumed by the sweep with the same id, and the provider opens it once', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        /** @var list<string> */
        public array $opened = [];

        public bool $loseAnswer = true;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            $charge = $this->inner->createCharge($data);
            $this->opened[] = $charge->providerId;
            throw_if($this->loseAnswer, RuntimeException::class, 'Timed out.');

            return $charge;
        }
    };
    app()->instance(PaymentGateway::class, $gateway);

    $charge = Charges::pix(Order::factory()->create()->id, brl(1000));
    $gateway->loseAnswer = false;
    travel(2)->minutes();
    artisan('payments:reconcile');

    $payment = Payment::query()->findOrFail($charge->paymentId);
    expect(array_values(array_unique($gateway->opened)))->toHaveCount(1)
        ->and($payment->provider_id)->toBe($gateway->opened[0])
        ->and($payment->pix_code)->not->toBeNull()
        ->and($payment->status)->toBe(PaymentStatus::Pending);
});

test('a charge the provider refuses is recorded failed and announced, even with no provider id', function (): void {
    Event::fake([PaymentFailed::class]);
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw new ChargeRefused(PaymentProvider::Fake, 'Card blocked.');
        }
    });

    $charge = Charges::card(Order::factory()->create()->id, brl(8000));

    expect($charge->status)->toBe(PaymentStatus::Failed)
        ->and(Payment::query()->findOrFail($charge->paymentId)->provider_id)->toBeNull();
    Event::assertDispatched(PaymentFailed::class);
});

test('without idempotency at the provider a charge with no answer is not sent again, and is raised once for a person', function (): void {
    $log = Log::spy();
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public int $calls = 0;

        public function supportsIdempotency(): bool
        {
            return false;
        }

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            ++$this->calls;

            throw new RuntimeException('Timed out.');
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    Charges::card(Order::factory()->create()->id, brl(8000));

    foreach ([2, 30, 30, 5] as $minutes) {
        travel($minutes)->minutes();
        artisan('payments:reconcile');
    }

    expect($gateway->calls)->toBe(1);
    $log->shouldHaveReceived('error')->withArgs(fn (string $message): bool => str_contains($message, 'no answer'))->once();
});

test('asking again for the same order, amount and method returns the open charge instead of opening another', function (): void {
    $order = Order::factory()->create()->id;

    $first = Charges::pix($order, brl(1000));
    $again = Charges::pix($order, brl(1000));
    $other = Charges::pix($order, brl(1500));

    expect($again->paymentId)->toBe($first->paymentId)
        ->and($again->pixCode)->toBe($first->pixCode)
        ->and($other->paymentId)->not->toBe($first->paymentId);
    assertDatabaseCount('payments', 2);
});

test('an order already paid is not charged again', function (): void {
    $order = Order::factory()->create()->id;
    Charges::paidPix($order, brl(1000));

    expect(fn (): ChargeData => Charges::pix($order, brl(1000)))->toThrow(OrderAlreadyPaid::class);
});

test('a charge resumed by the sweep raises no alarm of no answer, even an hour late', function (): void {
    $log = Log::spy();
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
    $charge = Charges::pix(Order::factory()->create()->id, brl(8000), CarbonImmutable::now()->addHours(2));

    $gateway->down = false;
    travel(61)->minutes();
    artisan('payments:reconcile');

    expect(Charges::providerId($charge))->not->toBe('');
    $log->shouldNotHaveReceived('error');
});

/*
 * Decided 2026-12-30: a charge the provider never answered moved no money (the customer never saw the Pix code, and a
 * card is only confirmed by the customer with the provider's answer), so past its deadline it is closed here.
 */
test('a Pix with no answer is not sent again once it has expired, and is closed expired', function (): void {
    Event::fake([PaymentExpired::class]);
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public int $calls = 0;

        public bool $down = true;

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            ++$this->calls;
            throw_if($this->down, RuntimeException::class, 'Timed out.');

            return $this->inner->createCharge($data);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $charge = Charges::pix(Order::factory()->create()->id, brl(1000), CarbonImmutable::now()->addMinutes(10));

    $gateway->down = false;
    travel(11)->minutes();
    artisan('payments:reconcile');

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);

    travel(2)->minutes();
    artisan('payments:reconcile');

    expect($gateway->calls)->toBe(1)
        ->and(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Expired);
    Event::assertDispatched(PaymentExpired::class);
});

test('a card charge with no answer for a day is closed failed', function (): void {
    Event::fake([PaymentFailed::class]);
    app()->instance(PaymentGateway::class, new class(Charges::gateway()) extends ForwardingGateway
    {
        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw new RuntimeException('Timed out.');
        }
    });
    $charge = Charges::card(Order::factory()->create()->id, brl(8000));

    travel(23)->hours();
    artisan('payments:reconcile');
    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);

    travel(61)->minutes();
    artisan('payments:reconcile');

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Failed);
    Event::assertDispatched(PaymentFailed::class);
});

test('without idempotency at the provider a charge with no answer is not reused: asking again opens another', function (): void {
    $gateway = new class(Charges::gateway()) extends ForwardingGateway
    {
        public bool $down = true;

        public function supportsIdempotency(): bool
        {
            return false;
        }

        public function createCharge(ChargeRequestData $data): ProviderChargeData
        {
            throw_if($this->down, RuntimeException::class, 'Timed out.');

            return $this->inner->createCharge($data);
        }
    };
    app()->instance(PaymentGateway::class, $gateway);
    $order = Order::factory()->create()->id;
    $first = Charges::card($order, brl(8000));

    $gateway->down = false;
    $again = Charges::card($order, brl(8000));

    expect($again->paymentId)->not->toBe($first->paymentId)
        ->and(Charges::providerId($again))->not->toBe('');
});

test('an open Pix that expires before the expiry asked for is cancelled and replaced, not handed back', function (): void {
    $order = Order::factory()->create()->id;
    $first = Charges::pix($order, brl(1000), CarbonImmutable::now()->addMinutes(10));

    $again = Charges::pix($order, brl(1000), CarbonImmutable::now()->addMinutes(30));
    $same = Charges::pix($order, brl(1000), CarbonImmutable::now()->addMinutes(20));

    expect($again->paymentId)->not->toBe($first->paymentId)
        ->and($same->paymentId)->toBe($again->paymentId)
        ->and(Payment::query()->findOrFail($first->paymentId)->status)->toBe(PaymentStatus::Cancelled);
});
