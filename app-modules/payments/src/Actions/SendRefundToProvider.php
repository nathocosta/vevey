<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\RefundData;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Exceptions\RefundRefused;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;

/**
 * Sends a pending refund to the provider, with the refund's own id as the reference (and idempotency key), then asks
 * the provider how it stands. Only an answer changes the refund (decided 2026-12-30): the provider refused it
 * (RefundRefused: failed, its amount free again); the provider took it (its id is kept and the query decides the
 * status); no answer (timeout, network, any other error: it stays pending, keeping its amount, and is scheduled to be
 * sent again). No error goes back in any of the three: the refund is returned as it stands.
 *
 * Sending again is only safe with a provider that supports idempotency, so a retry to any other provider is not sent:
 * the payment is only queried, in case the provider lists the refund by our reference, and a person resolves it.
 */
final readonly class SendRefundToProvider
{
    /**
     * Minutes until the next send, by the number of sends so far; past the list, every hour.
     */
    private const array BACKOFF_MINUTES = [1 => 5, 2 => 15];

    private const int LAST_BACKOFF_MINUTES = 60;

    public function __construct(
        private SyncPaymentWithProvider $sync,
        private ?PaymentGateway $gateway = null,
    ) {}

    /**
     * @param  bool  $isRetry  a refund sent before with no answer: sent again only to an idempotent provider
     */
    public function handle(string $refundId, bool $isRetry = false): RefundData
    {
        $refund = PaymentRefund::query()->findOrFail($refundId);
        $payment = Payment::query()->findOrFail($refund->payment_id);

        if (! $refund->status->isPending() || $refund->provider_refund_id !== null || $payment->provider_id === null) {
            return RefundData::fromModel($refund);
        }

        $gateway = GatewayMismatch::unlessBound($payment, $this->gateway);

        if ($isRetry && ! $gateway->supportsIdempotency()) {
            $this->syncQuietly($payment->id);

            return RefundData::fromModel($refund->refresh());
        }

        $attempts = $refund->attempts + 1;

        try {
            $providerRefundId = $gateway->refund($payment->provider_id, $refund->amount_cents, $refund->id);
        } catch (RefundRefused $refused) {
            PaymentRefund::query()->whereKey($refund->id)->where('status', PaymentRefundStatus::Pending)
                ->update(['status' => PaymentRefundStatus::Failed, 'attempts' => $attempts, 'next_attempt_at' => null]);
            Log::info('The provider refused a refund.', ['payment_refund_id' => $refund->id, 'reason' => $refused->reason]);

            return RefundData::fromModel($refund->refresh());
        } catch (Throwable $throwable) {
            PaymentRefund::query()->whereKey($refund->id)
                ->update(['attempts' => $attempts, 'next_attempt_at' => now()->addMinutes(self::BACKOFF_MINUTES[$attempts] ?? self::LAST_BACKOFF_MINUTES)]);
            Log::warning('No answer from the provider when refunding; the refund stays pending.', ['payment_refund_id' => $refund->id, 'error' => $throwable->getMessage()]);
            $this->syncQuietly($payment->id);

            return RefundData::fromModel($refund->refresh());
        }

        PaymentRefund::query()->whereKey($refund->id)->whereNull('provider_refund_id')
            ->update(['provider_refund_id' => $providerRefundId, 'attempts' => $attempts, 'next_attempt_at' => null]);
        $this->syncQuietly($payment->id);

        return RefundData::fromModel($refund->refresh());
    }

    private function syncQuietly(string $paymentId): void
    {
        try {
            $this->sync->handle($paymentId);
        } catch (Throwable $throwable) {
            Log::warning('Could not ask the provider about a refund; the sweep will.', ['payment_id' => $paymentId, 'error' => $throwable->getMessage()]);
        }
    }
}
