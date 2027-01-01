<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\CreateChargeData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Exceptions\AmountIsNotPositive;
use Vevey\Payments\Exceptions\NoPaymentProvider;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Support\OrderPaymentLock;

/**
 * Opens a charge of an order and returns what the customer needs to pay it (for a Pix, the copy-and-paste code and the
 * expiry). Decided 2026-12-30:
 *
 * - The order must already be committed: call this after the order's own transaction, never inside it, or a rollback
 *   of the order leaves a charge open at the provider with no order behind it.
 * - Our database first, then the provider: the row is committed pending, with no provider id, and only then is the
 *   provider asked to open it (OpenChargeAtProvider), with the row's id as the idempotency key. A charge with no answer
 *   stays pending and the overdue sweep resumes it; no error goes back.
 * - Opening a charge never moves money: a Pix is paid by the customer, a card is confirmed by the customer.
 * - An open charge of the same order, amount and method is returned instead of opening another, so asking again (a
 *   retry, a double click) never opens a second charge. Not when it was asked to be cancelled, when it has no answer
 *   and cannot be sent again (a provider without idempotency), or when it expires before the expiry asked for: that
 *   one is cancelled and replaced, so the customer gets the time the order asked for. An order already paid is refused.
 *
 * The payment is always recorded pending; its status only follows what the provider answers (golden rule).
 */
final readonly class CreateCharge
{
    /**
     * An open charge expiring at most this much before the expiry asked for is the same charge.
     */
    private const int EXPIRY_SLACK_SECONDS = 60;

    public function __construct(
        private OpenChargeAtProvider $open,
        private CancelCharge $cancel,
        private ?PaymentGateway $gateway = null,
    ) {}

    /**
     * @throws InvalidArgumentException when the method cannot be charged online, the amount is not positive, a Pix has
     *                                  no expiry or the expiry is past
     * @throws OrderAlreadyPaid when the order already has a paid payment
     * @throws NoPaymentProvider when no provider is bound
     */
    public function handle(CreateChargeData $data): ChargeData
    {
        throw_unless($data->method->canBeChargedByProvider(), InvalidArgumentException::class, "A provider cannot charge {$data->method->value}.");
        throw_unless($data->amount->isPositive(), AmountIsNotPositive::class);
        throw_if($data->method->isPix() && ! $data->expiresAt instanceof CarbonImmutable, InvalidArgumentException::class, 'A Pix charge must have an expiry.');
        throw_if($data->expiresAt?->isPast() === true, InvalidArgumentException::class, 'A charge must expire in the future.');

        $gateway = $this->gateway ?? throw new NoPaymentProvider;

        return OrderPaymentLock::whileUnpaid($data->orderId, function () use ($data, $gateway): ChargeData {
            $open = Payment::query()
                ->where('order_id', $data->orderId)
                ->where('status', PaymentStatus::Pending)
                ->where('provider', $gateway->provider())
                ->where('method', $data->method)
                ->where('amount_cents', $data->amount->getMinorAmount()->toInt())
                ->whereNull('cancel_requested_at')
                ->where(fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest()
                ->first();

            if ($open instanceof Payment && $this->isReusable($gateway, $open, $data)) {
                return $this->open->handle($open->id, isRetry: true, description: $data->description);
            }

            if ($open instanceof Payment && $open->provider_id !== null) {
                $this->cancel->handle($open->id);
            }

            $payment = new Payment([
                'order_id' => $data->orderId,
                'amount_cents' => $data->amount,
                'method' => $data->method,
                'provider' => $gateway->provider(),
                'provider_id' => null,
                'status' => PaymentStatus::Pending,
                'expires_at' => $data->expiresAt,
            ]);
            $payment->id = (string) Str::uuid7();
            $payment->save();

            return $this->open->handle($payment->id, description: $data->description);
        });
    }

    private function isReusable(PaymentGateway $gateway, Payment $open, CreateChargeData $data): bool
    {
        if ($open->provider_id === null && ! OpenChargeAtProvider::mayResend($gateway, $open)) {
            return false;
        }

        return ! $data->expiresAt instanceof CarbonImmutable
            || $open->expires_at?->greaterThanOrEqualTo($data->expiresAt->subSeconds(self::EXPIRY_SLACK_SECONDS)) === true;
    }
}
