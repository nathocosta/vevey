<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\ProviderRefundData;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Payments\Support\PaymentTransitions;

/**
 * The golden rule (ADR 1): asks the provider how the charge stands and records exactly that. Every change of a
 * provider's payment comes through here, whatever triggered it (webhook, overdue sweep, cancellation, refund). The
 * query runs outside the lock, so a slow provider never holds the row; the answer is then applied under the lock and
 * checked against the locked status. A manual payment has no provider and is returned as it is.
 */
final readonly class SyncPaymentWithProvider
{
    public function __construct(
        private PaymentTransitions $transitions,
        private ?PaymentGateway $gateway = null,
    ) {}

    public function handle(string $paymentId): ChargeData
    {
        $payment = Payment::query()->findOrFail($paymentId);

        if ($payment->provider->isManual() || $payment->provider_id === null) {
            return ChargeData::fromModel($payment);
        }

        $gateway = GatewayMismatch::unlessBound($payment, $this->gateway);

        $charge = $gateway->fetchCharge($payment->provider_id);

        return DB::transaction(function () use ($paymentId, $charge): ChargeData {
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);

            $this->transitions->moveTo($payment, $charge->status->toPaymentStatus(), $charge->paidAt);

            if ($payment->status->wasPaid()) {
                $this->applyRefunds($payment, $charge);
            }

            return ChargeData::fromModel($payment);
        });
    }

    /**
     * Brings every refund the provider reports into payment_refunds: ours are matched by the reference they carry
     * back, one made at the provider directly gets a row with no user. What the provider says about a refund prevails
     * over ours (decided 2026-12-30), and only a refund that just succeeded counts. A succeeded refund is final: money
     * already given back is never taken back into the payment. A refund the provider does not report is left as it is:
     * not reported is not an answer, the refund may be listed late.
     */
    private function applyRefunds(Payment $payment, ProviderChargeData $charge): void
    {
        foreach ($charge->refunds as $providerRefund) {
            $refund = $this->findRefund($payment, $providerRefund) ?? new PaymentRefund([
                'payment_id' => $payment->id,
                'amount_cents' => $providerRefund->amount,
                'status' => PaymentRefundStatus::Pending,
            ]);

            $refund->provider_refund_id ??= $providerRefund->providerRefundId;
            $refund->next_attempt_at = null;

            if ($refund->status->isSucceeded()) {
                $refund->save();

                continue;
            }

            if (! $providerRefund->status->isSucceeded()) {
                $refund->status = $providerRefund->status;
                $refund->save();

                continue;
            }

            $this->transitions->refundSucceeded($payment, $refund, $providerRefund->refundedAt);
        }
    }

    private function findRefund(Payment $payment, ProviderRefundData $providerRefund): ?PaymentRefund
    {
        return PaymentRefund::query()
            ->where('payment_id', $payment->id)
            ->where(function (Builder $query) use ($providerRefund): void {
                $query->where('provider_refund_id', $providerRefund->providerRefundId);

                if ($providerRefund->reference !== null && Str::isUuid($providerRefund->reference)) {
                    $query->orWhereKey($providerRefund->reference);
                }
            })
            ->lockForUpdate()
            ->first();
    }
}
