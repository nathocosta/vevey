<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;

/**
 * Gives back all or part of a payment. `userId` is the staff member who asked, for the record; whether they may is
 * checked by the caller (`create_payment_refunds`).
 */
final readonly class RefundPaymentData
{
    public function __construct(
        public string $paymentId,
        public Money $amount,
        public ?string $reason = null,
        public ?string $userId = null,
    ) {}
}
