<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\RefundData;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Exceptions\PaymentNotRefundable;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Support\PaymentTransitions;

/**
 * Gives back all or part of a paid payment, one row per refund (decided 2026-12-20). The refund is first written as
 * pending under the payment's lock, so two refunds at once can never exceed what was paid: a pending refund already
 * keeps its amount. A counter payment is given back by hand and succeeds at once. A provider's payment is refunded by
 * SendRefundToProvider, and the refund only changes with the provider's answer (decided 2026-12-30): never failed by the
 * passing of time, so a refund the provider made but lists late is never made twice. No error goes back once the row
 * is written; the refund is returned as it stands (pending, succeeded or failed). Whether the caller may refund
 * (`create_payment_refunds`) is checked by the caller.
 */
final readonly class RefundPayment
{
    /**
     * A refund is written already due for the sweep, so it is sent even if the process dies before calling the
     * provider; this grace keeps the sweep from racing the first call.
     */
    private const int SEND_GRACE_MINUTES = 1;

    public function __construct(
        private SyncPaymentWithProvider $sync,
        private SendRefundToProvider $send,
        private PaymentTransitions $transitions,
        private ?PaymentGateway $gateway = null,
    ) {}

    /**
     * @throws PaymentNotRefundable when the payment was not paid or the amount is more than is left to refund
     * @throws GatewayMismatch when the payment belongs to a provider other than the bound one
     * @throws InvalidArgumentException when the amount is not positive
     */
    public function handle(RefundPaymentData $data): RefundData
    {
        throw_unless($data->amount->isPositive(), InvalidArgumentException::class, 'A refund must be of a positive amount.');

        $payment = Payment::query()->findOrFail($data->paymentId);
        $throughProvider = ! $payment->provider->isManual() && $payment->provider_id !== null;

        if ($throughProvider) {
            GatewayMismatch::unlessBound($payment, $this->gateway);

            if ($payment->status->isPending() || $payment->refunds()->where('status', PaymentRefundStatus::Pending)->whereNull('provider_refund_id')->exists()) {
                $this->syncQuietly($payment->id);
            }
        }

        $refund = DB::transaction(function () use ($data): PaymentRefund {
            $payment = Payment::query()->lockForUpdate()->findOrFail($data->paymentId);
            $refundable = $payment->refundableAmount();

            if (! $payment->status->isRefundable() || $data->amount->isGreaterThan($refundable)) {
                throw new PaymentNotRefundable($payment->id, $payment->status, $data->amount, $refundable);
            }

            $refund = PaymentRefund::query()->create([
                'payment_id' => $payment->id,
                'amount_cents' => $data->amount,
                'status' => PaymentRefundStatus::Pending,
                'reason' => $data->reason,
                'user_id' => $data->userId,
                'next_attempt_at' => $payment->provider->isManual() ? null : now()->addMinutes(self::SEND_GRACE_MINUTES),
            ]);

            if ($payment->provider->isManual()) {
                $this->transitions->refundSucceeded($payment, $refund);
            }

            return $refund;
        });

        if (! $throughProvider) {
            return RefundData::fromModel($refund);
        }

        return $this->send->handle($refund->id);
    }

    /**
     * A refund with no answer may have reached the provider, and a paid notice may have been lost: asking first lets a
     * new refund see both.
     */
    private function syncQuietly(string $paymentId): void
    {
        try {
            $this->sync->handle($paymentId);
        } catch (Throwable $throwable) {
            Log::warning('Could not ask the provider about a pending refund before a new one.', ['payment_id' => $paymentId, 'error' => $throwable->getMessage()]);
        }
    }
}
