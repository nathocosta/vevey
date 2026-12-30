<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\ProcessPaymentEvent;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Jobs\ProcessPaymentEventJob;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Tests\Support\Charges;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\call;
use function Pest\Laravel\postJson;

/**
 * @param  array{body: string, headers: array<string, list<string>>}  $webhook
 * @return TestResponse<Response>
 */
function postWebhook(array $webhook, string $provider = 'fake'): TestResponse
{
    return call('POST', route('payments::webhooks.store', ['provider' => $provider]), server: Charges::server($webhook['headers']), content: $webhook['body']);
}

test('a webhook is stored and processed on the queue, and the provider gets 200 at once', function (): void {
    Queue::fake();
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));
    $webhook = Charges::gateway()->webhook(Charges::providerId($charge));

    postWebhook($webhook)->assertOk();

    $event = PaymentEvent::query()->sole();
    expect($event->payment_id)->toBe($charge->paymentId)
        ->and($event->processed_at)->toBeNull()
        ->and($event->payload['charge_id'])->toBe(Charges::providerId($charge));
    Queue::assertPushed(ProcessPaymentEventJob::class, fn (ProcessPaymentEventJob $job): bool => $job->paymentEventId === $event->id);
});

test('the payment turns paid only after the provider confirms it when asked', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $order = Order::factory()->create()->id;
    $charge = Charges::pix($order, brl(3000));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));

    Charges::deliverWebhook($charge);

    $payment = Payment::query()->findOrFail($charge->paymentId);
    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->paid_at)->not->toBeNull();
    expect(PaymentEvent::query()->sole()->processed_at)->not->toBeNull();
    Event::assertDispatched(PaymentConfirmed::class, fn (PaymentConfirmed $event): bool => $event->paymentId === $charge->paymentId
        && $event->orderId === $order
        && $event->amount->isEqualTo(brl(3000)));
});

/*
 * Golden rule: the webhook only warns. Whatever its payload claims, the status comes from the query.
 */
test('a webhook that claims the charge was paid changes nothing while the provider says pending', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));

    Charges::deliverWebhook($charge, ['status' => 'paid', 'paid' => true]);

    expect(Payment::query()->findOrFail($charge->paymentId)->status)->toBe(PaymentStatus::Pending);
    expect(PaymentEvent::query()->sole()->processed_at)->not->toBeNull();
    Event::assertNotDispatched(PaymentConfirmed::class);
});

test('the same notice delivered twice is stored and processed once', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));
    Charges::gateway()->markAsPaid(Charges::providerId($charge));
    $webhook = Charges::gateway()->webhook(Charges::providerId($charge));

    postWebhook($webhook)->assertOk();
    postWebhook($webhook)->assertOk();

    assertDatabaseCount('payment_events', 1);
    Event::assertDispatchedTimes(PaymentConfirmed::class, 1);
});

test('a notice with a wrong signature is refused and nothing is stored', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));
    $webhook = Charges::gateway()->webhook(Charges::providerId($charge));
    $webhook['headers']['x-fake-signature'] = ['forged'];

    postWebhook($webhook)->assertUnauthorized();

    assertDatabaseCount('payment_events', 0);
});

test('a notice for a provider other than the bound one is not found', function (string $provider): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));

    postWebhook(Charges::gateway()->webhook(Charges::providerId($charge)), $provider)->assertNotFound();

    assertDatabaseCount('payment_events', 0);
})->with(['manual', 'some-bank']);

test('a notice about an unknown charge is kept and waits for the charge, unprocessed', function (): void {
    postWebhook(Charges::gateway()->webhook('fake_ch_nobody'))->assertOk();

    $event = PaymentEvent::query()->sole();
    expect($event->payment_id)->toBeNull()
        ->and($event->processed_at)->toBeNull();
});

test('the webhook route is outside the web group, so it needs no session or CSRF token', function (): void {
    $middleware = Route::getRoutes()->getByName('payments::webhooks.store')?->gatherMiddleware() ?? ['missing'];

    expect($middleware)->not->toContain('web')
        ->and(collect($middleware)->filter(fn (string $name): bool => str_contains(strtolower($name), 'csrf') || str_contains(strtolower($name), 'session'))->all())->toBe([]);
});

/*
 * The order may open the charge inside its own transaction: the provider can notify before the payment row is
 * committed. The notice must wait for it instead of being dropped.
 */
test('a notice that arrives before its charge is committed is processed once the charge exists', function (): void {
    Event::fake([PaymentConfirmed::class]);
    $gateway = Charges::gateway();
    $paymentId = (string) Str::uuid7();
    $providerCharge = $gateway->createCharge(new ChargeRequestData($paymentId, brl(3000), PaymentMethod::Pix, CarbonImmutable::now()->addMinutes(30), null));
    $gateway->markAsPaid($providerCharge->providerId);

    postWebhook($gateway->webhook($providerCharge->providerId))->assertOk();

    $event = PaymentEvent::query()->sole();
    expect($event->processed_at)->toBeNull();

    Payment::factory()->forOrder(Order::factory()->create()->id)->create(['id' => $paymentId, 'provider_id' => $providerCharge->providerId, 'amount_cents' => brl(3000)]);
    resolve(ProcessPaymentEvent::class)->handle($event->id);

    expect(Payment::query()->findOrFail($paymentId)->status)->toBe(PaymentStatus::Paid)
        ->and($event->refresh()->processed_at)->not->toBeNull();
    Event::assertDispatched(PaymentConfirmed::class);
});

test('a notice about a charge that never appears is given up after an hour and kept for investigation', function (): void {
    $event = PaymentEvent::factory()->create(['created_at' => now()->subMinutes(61)]);

    resolve(ProcessPaymentEvent::class)->handle($event->id);

    expect($event->refresh()->processed_at)->not->toBeNull()
        ->and($event->payment_id)->toBeNull();
});

test('without a provider bound, as in production before an integration exists, the webhook is not found', function (): void {
    app()->offsetUnset(PaymentGateway::class);

    postJson(route('payments::webhooks.store', ['provider' => 'fake']), [])->assertNotFound();
});

test('a signed notice with no event id, or that is not JSON, is refused and nothing is stored', function (array $payload): void {
    $body = $payload === [] ? 'not json' : json_encode($payload, JSON_THROW_ON_ERROR);
    $headers = [FakePaymentGateway::SIGNATURE_HEADER => [Charges::gateway()->sign($body)]];

    postWebhook(['body' => $body, 'headers' => $headers])->assertBadRequest();

    assertDatabaseCount('payment_events', 0);
})->with([
    'no event id' => [['charge_id' => 'fake_ch_1', 'type' => 'charge.updated']],
    'empty event id' => [['id' => '', 'charge_id' => 'fake_ch_1']],
    'not json' => [[]],
]);

/*
 * An account or payout notice is legitimate and carries no charge: refusing it would make the provider send it again
 * forever, or turn the webhook off.
 */
test('a signed notice about no charge is answered 200 and ignored', function (): void {
    Queue::fake();
    $body = json_encode(['id' => 'fake_evt_1', 'type' => 'account.updated'], JSON_THROW_ON_ERROR);

    postWebhook(['body' => $body, 'headers' => [FakePaymentGateway::SIGNATURE_HEADER => [Charges::gateway()->sign($body)]]])->assertOk();

    assertDatabaseCount('payment_events', 0);
    Queue::assertNothingPushed();
});

test('a notice is kept exactly as it arrived, body and signature, for audit', function (): void {
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));
    $webhook = Charges::gateway()->webhook(Charges::providerId($charge));
    Queue::fake();

    postWebhook($webhook)->assertOk();

    $event = PaymentEvent::query()->sole();
    expect($event->raw_body)->toBe($webhook['body'])
        ->and($event->headers[FakePaymentGateway::SIGNATURE_HEADER] ?? null)->toBe($webhook['headers'][FakePaymentGateway::SIGNATURE_HEADER]);
});

test('credentials and cookies in the headers of a notice are not stored', function (): void {
    Queue::fake();
    $charge = Charges::pix(Order::factory()->create()->id, brl(3000));
    $webhook = Charges::gateway()->webhook(Charges::providerId($charge));
    $webhook['headers'] += [
        'authorization' => ['Bearer secret'],
        'cookie' => ['session=secret'],
        'proxy-authorization' => ['Basic secret'],
        'x-api-key' => ['secret'],
        'x-auth-token' => ['secret'],
        'x-client-secret' => ['secret'],
        'x-password' => ['secret'],
    ];

    postWebhook($webhook)->assertOk();

    $stored = array_keys(PaymentEvent::query()->sole()->headers);
    expect(array_values(array_intersect($stored, ['authorization', 'cookie', 'proxy-authorization', 'x-api-key', 'x-auth-token', 'x-client-secret', 'x-password'])))->toBe([])
        ->and($stored)->toContain(FakePaymentGateway::SIGNATURE_HEADER);
});
