<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The provider declined the charge (a card, usually): the order may offer another try.
 */
final readonly class PaymentFailed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
    ) {}
}
