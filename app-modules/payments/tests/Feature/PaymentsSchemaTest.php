<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Models\PaymentRefund;

test('a payment reads its amount as Money and its method, provider and status as enums', function (): void {
    $payment = Payment::factory()->forOrder(Order::factory()->create()->id)->manual(PaymentMethod::DebitCard)->create(['amount_cents' => brl(4321)])->fresh();

    expect($payment->amount_cents->isEqualTo(brl(4321)))->toBeTrue()
        ->and($payment->method->isDebitCard())->toBeTrue()
        ->and($payment->provider->isManual())->toBeTrue()
        ->and($payment->status->isPaid())->toBeTrue();
});

test('the provider id is unique per provider, not across providers', function (): void {
    $order = Order::factory()->create()->id;
    Payment::factory()->forOrder($order)->create(['provider_id' => 'ch_1']);

    expect(fn () => Payment::factory()->forOrder($order)->create(['provider_id' => 'ch_1']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('a webhook event is stored once per provider and event id', function (): void {
    PaymentEvent::factory()->create(['event_id' => 'evt_1']);

    expect(fn () => PaymentEvent::factory()->create(['event_id' => 'evt_1']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('a payment cannot point to an order that does not exist', function (): void {
    expect(fn () => Payment::factory()->forOrder('0194c1b2-0000-7000-8000-000000000000')->create())
        ->toThrow(QueryException::class);
});

/*
 * The CHECKs exist only on Postgres (see the migrations).
 */
test('the database refuses inconsistent payments and refunds', function (Closure $write, string $constraint): void {
    expect($write)->toThrow(QueryException::class, $constraint);
})->with([
    'zero amount' => [fn () => Payment::factory()->forOrder(Order::factory()->create()->id)->create(['amount_cents' => brl(0)]), 'payments_amount_check'],
    'provider charge paid without its id' => [fn () => Payment::factory()->forOrder(Order::factory()->create()->id)->paid()->create(['provider' => PaymentProvider::Fake, 'provider_id' => null]), 'payments_provider_id_check'],
    'paid without a date' => [fn () => Payment::factory()->forOrder(Order::factory()->create()->id)->create(['status' => PaymentStatus::Paid, 'paid_at' => null]), 'payments_paid_at_check'],
    'zero refund' => [fn () => PaymentRefund::factory()->for(Payment::factory()->forOrder(Order::factory()->create()->id)->paid())->create(['amount_cents' => brl(0)]), 'payment_refunds_amount_check'],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the foreign keys other modules and the webhook look up by are indexed', function (string $table, string $column): void {
    $indexed = DB::table('pg_indexes')
        ->where('tablename', $table)
        ->where('indexdef', 'like', "%({$column})%")
        ->exists();

    expect($indexed)->toBeTrue();
})->with([
    ['payments', 'order_id'],
    ['payment_events', 'payment_id'],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('a provider charge may have no id while pending, when the provider refused it, or when it was closed never answered', function (PaymentStatus $status): void {
    $payment = Payment::factory()->forOrder(Order::factory()->create()->id)->create(['provider' => PaymentProvider::Fake, 'provider_id' => null, 'status' => $status]);

    expect($payment->exists)->toBeTrue();
})->with([PaymentStatus::Pending, PaymentStatus::Failed, PaymentStatus::Expired]);
