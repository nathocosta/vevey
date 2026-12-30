<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * A payment received at the counter (ADR 5): cash, the card machine or a Pix to the shop's key, already confirmed by
 * whoever received it.
 */
final readonly class RecordManualPaymentData
{
    public function __construct(
        public string $orderId,
        public Money $amount,
        public PaymentMethod $method,
    ) {}
}
