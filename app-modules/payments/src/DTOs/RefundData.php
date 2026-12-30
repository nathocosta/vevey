<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Models\PaymentRefund;

/**
 * A refund as other modules see it. A provider may still be working on it (pending).
 */
final readonly class RefundData
{
    public function __construct(
        public string $refundId,
        public string $paymentId,
        public Money $amount,
        public PaymentRefundStatus $status,
    ) {}

    public static function fromModel(PaymentRefund $refund): self
    {
        return new self(
            refundId: $refund->id,
            paymentId: $refund->payment_id,
            amount: $refund->amount_cents,
            status: $refund->status,
        );
    }
}
