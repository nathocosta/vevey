<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\RecordManualPaymentData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Support\OrderPaymentLock;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * A payment received at the counter (ADR 5): there is no provider to ask, so it is born paid, confirmed by whoever
 * received it. It announces PaymentConfirmed like any other payment (decided 2026-12-20), so whoever listens sees
 * counter and site sales the same way. An order already paid is refused, until split payments are decided.
 */
final readonly class RecordManualPayment
{
    public function __construct(private PublishToOutbox $outbox) {}

    /**
     * @throws InvalidArgumentException when the amount is not positive
     * @throws OrderAlreadyPaid when the order already has a paid payment (a double click at the counter)
     */
    public function handle(RecordManualPaymentData $data): ChargeData
    {
        throw_unless($data->amount->isPositive(), InvalidArgumentException::class, 'A payment must be of a positive amount.');

        return OrderPaymentLock::whileUnpaid($data->orderId, fn (): ChargeData => DB::transaction(function () use ($data): ChargeData {
            $paidAt = CarbonImmutable::now();

            $payment = Payment::query()->create([
                'order_id' => $data->orderId,
                'amount_cents' => $data->amount,
                'method' => $data->method,
                'provider' => PaymentProvider::Manual,
                'provider_id' => null,
                'status' => PaymentStatus::Paid,
                'paid_at' => $paidAt,
            ]);

            $this->outbox->handle(new PaymentConfirmed($payment->id, $payment->order_id, $payment->amount_cents, $payment->method, $paidAt));

            return ChargeData::fromModel($payment);
        }));
    }
}
