<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use Brick\Money\Money;
use DomainException;
use Vevey\Payments\Enums\PaymentStatus;

/**
 * A refund was asked for a payment that was never paid, or for more than is left to refund.
 */
final class PaymentNotRefundable extends DomainException
{
    public function __construct(
        public readonly string $paymentId,
        public readonly PaymentStatus $status,
        public readonly Money $requested,
        public readonly Money $refundable,
    ) {
        parent::__construct("Payment {$paymentId} ({$status->value}) cannot refund {$requested}; refundable: {$refundable}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'status' => $this->status->value,
            'requested_cents' => $this->requested->getMinorAmount()->toInt(),
            'refundable_cents' => $this->refundable->getMinorAmount()->toInt(),
        ];
    }
}
