<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Models\Payment;

/**
 * Stops an open charge from being paid, for example when its order is cancelled (decided 2026-12-20). Asks the provider
 * to cancel, then asks how the charge stands and records that: cancelled if the provider confirms, paid if the customer
 * paid in the meantime, still pending if the provider cannot cancel (the overdue sweep closes it when it expires).
 * A charge that is not pending is returned as it is.
 *
 * The request is recorded (`cancel_requested_at`) before anything else. A charge with no answer yet has no provider id
 * to cancel but may exist at the provider: it is sent again with the same id to find it (idempotent providers only)
 * and cancelled; if the provider still does not answer, the sweep cancels it as soon as it opens (decided 2026-12-30).
 */
final readonly class CancelCharge
{
    public function __construct(
        private SyncPaymentWithProvider $sync,
        private OpenChargeAtProvider $open,
        private ?PaymentGateway $gateway = null,
    ) {}

    public function handle(string $paymentId): ChargeData
    {
        $payment = Payment::query()->findOrFail($paymentId);

        if (! $payment->status->isPending() || $payment->provider->isManual()) {
            return ChargeData::fromModel($payment);
        }

        $gateway = GatewayMismatch::unlessBound($payment, $this->gateway);

        Payment::query()->whereKey($payment->id)->whereNull('cancel_requested_at')->update(['cancel_requested_at' => now()]);

        if ($payment->provider_id === null) {
            $this->open->handle($payment->id, isRetry: true);
            $payment->refresh();

            if ($payment->provider_id === null || ! $payment->status->isPending()) {
                return ChargeData::fromModel($payment);
            }
        }

        try {
            $gateway->cancelCharge($payment->provider_id);
        } catch (Throwable $throwable) {
            Log::warning('The provider did not cancel the charge.', ['payment_id' => $payment->id, 'error' => $throwable->getMessage()]);
        }

        try {
            $charge = $this->sync->handle($payment->id);
        } catch (Throwable $throwable) {
            Log::warning('Could not ask the provider about a charge after cancelling it; the sweep will.', ['payment_id' => $payment->id, 'error' => $throwable->getMessage()]);

            return ChargeData::fromModel($payment);
        }

        if ($charge->status->isPending()) {
            Log::info('Charge still open at the provider after cancelling; it will close when it expires.', ['payment_id' => $payment->id]);
        }

        return $charge;
    }
}
