<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Brick\Money\Money;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A refund of a payment concluded: `amount` went back now, `totalRefunded` so far, and whether that is all of it.
 */
final readonly class PaymentRefunded implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
        public string $refundId,
        public Money $amount,
        public Money $totalRefunded,
        public bool $isFullyRefunded,
    ) {}
}
