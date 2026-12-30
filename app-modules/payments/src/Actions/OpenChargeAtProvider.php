<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Exceptions\ChargeRefused;
use Vevey\Payments\Exceptions\GatewayMismatch;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Support\PaymentTransitions;

/**
 * Asks the provider to open a charge whose row is already committed (decided 2026-12-30: our database first, then the
 * provider), with the row's id as the idempotency key, and completes the row with the provider's id and Pix code.
 *
 * Three outcomes, and only an answer changes the status: the provider opened it (the row stays pending, or follows a
 * query when the provider already reports it moved); the provider refused it (ChargeRefused: failed and announced);
 * no answer (timeout, network, any other error: the row stays pending with no provider id, logged, and no error goes
 * back, because the provider may have opened it). A charge with no answer is sent again by the overdue sweep, only to
 * a provider that supports idempotency and only before it expires, so it is never opened twice.
 */
final readonly class OpenChargeAtProvider
{
    public function __construct(
        private SyncPaymentWithProvider $sync,
        private PaymentTransitions $transitions,
        private ?PaymentGateway $gateway = null,
    ) {}

    /**
     * @param  bool  $isRetry  a charge sent before with no answer: sent again only to an idempotent provider
     */
    public function handle(string $paymentId, bool $isRetry = false, ?string $description = null): ChargeData
    {
        $payment = Payment::query()->findOrFail($paymentId);

        if ($payment->provider_id !== null || ! $payment->status->isPending()) {
            return ChargeData::fromModel($payment);
        }

        $gateway = GatewayMismatch::unlessBound($payment, $this->gateway);

        if ($isRetry && ! self::mayResend($gateway, $payment)) {
            return ChargeData::fromModel($payment);
        }

        try {
            $charge = $gateway->createCharge(new ChargeRequestData(
                paymentId: $payment->id,
                amount: $payment->amount_cents,
                method: $payment->method,
                expiresAt: $payment->expires_at?->toImmutable(),
                description: $description,
            ));
        } catch (ChargeRefused $refused) {
            return $this->refused($payment->id, $refused);
        } catch (Throwable $throwable) {
            Log::warning('No answer from the provider when opening a charge; it stays pending.', ['payment_id' => $payment->id, 'error' => $throwable->getMessage()]);

            return ChargeData::fromModel($payment);
        }

        Payment::query()->whereKey($payment->id)->whereNull('provider_id')->update([
            'provider_id' => $charge->providerId,
            'pix_code' => $charge->pixCode,
            'expires_at' => $charge->expiresAt ?? $payment->expires_at,
        ]);

        return $charge->status->isPending() ? ChargeData::fromModel($payment->refresh()) : $this->syncQuietly($payment);
    }

    /**
     * Sent again only to an idempotent provider, and never past its expiry: the customer never saw that charge, and a
     * provider would refuse an expiry in the past, over and over.
     */
    public static function mayResend(PaymentGateway $gateway, Payment $payment): bool
    {
        return $gateway->supportsIdempotency() && $payment->expires_at?->isPast() !== true;
    }

    private function refused(string $paymentId, ChargeRefused $refused): ChargeData
    {
        return DB::transaction(function () use ($paymentId, $refused): ChargeData {
            $payment = Payment::query()->lockForUpdate()->findOrFail($paymentId);
            $this->transitions->moveTo($payment, PaymentStatus::Failed);
            Log::info('The provider refused a charge.', ['payment_id' => $paymentId, 'reason' => $refused->reason]);

            return ChargeData::fromModel($payment);
        });
    }

    /**
     * The provider says the charge already moved: ask it, golden rule. If the query fails the charge stays pending and
     * the sweep asks again; no error goes back.
     */
    private function syncQuietly(Payment $payment): ChargeData
    {
        try {
            return $this->sync->handle($payment->id);
        } catch (Throwable $throwable) {
            Log::warning('Could not ask the provider about a charge it reported as settled on creation.', ['payment_id' => $payment->id, 'error' => $throwable->getMessage()]);

            return ChargeData::fromModel($payment->refresh());
        }
    }
}
