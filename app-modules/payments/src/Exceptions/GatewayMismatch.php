<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use LogicException;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Models\Payment;

/**
 * A payment of one provider was about to be queried, refunded or cancelled through another (after a switch of provider,
 * or a fake charge left over in staging). Nothing is sent to the wrong provider.
 */
final class GatewayMismatch extends LogicException
{
    public function __construct(
        public readonly string $paymentId,
        public readonly PaymentProvider $paymentProvider,
        public readonly PaymentProvider $boundProvider,
    ) {
        parent::__construct("Payment {$paymentId} belongs to {$paymentProvider->value}, but the bound gateway is {$boundProvider->value}.");
    }

    /**
     * The bound gateway, once it is the payment's own provider.
     *
     * @throws NoPaymentProvider when no provider is bound
     */
    public static function unlessBound(Payment $payment, ?PaymentGateway $gateway): PaymentGateway
    {
        throw_unless($gateway instanceof PaymentGateway, NoPaymentProvider::class);

        if ($payment->provider !== $gateway->provider()) {
            throw new self($payment->id, $payment->provider, $gateway->provider());
        }

        return $gateway;
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['payment_id' => $this->paymentId, 'payment_provider' => $this->paymentProvider->value, 'bound_provider' => $this->boundProvider->value];
    }
}
