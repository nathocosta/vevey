<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;

/**
 * A charge as other modules see it: enough to show the Pix (copy-and-paste code and expiry) and to know where it stands.
 */
final readonly class ChargeData
{
    public function __construct(
        public string $paymentId,
        public string $orderId,
        public Money $amount,
        public PaymentMethod $method,
        public PaymentProvider $provider,
        public PaymentStatus $status,
        public ?string $pixCode,
        public ?CarbonImmutable $expiresAt,
        public ?CarbonImmutable $paidAt,
    ) {}

    public static function fromModel(Payment $payment): self
    {
        return new self(
            paymentId: $payment->id,
            orderId: $payment->order_id,
            amount: $payment->amount_cents,
            method: $payment->method,
            provider: $payment->provider,
            status: $payment->status,
            pixCode: $payment->pix_code,
            expiresAt: $payment->expires_at?->toImmutable(),
            paidAt: $payment->paid_at?->toImmutable(),
        );
    }
}
