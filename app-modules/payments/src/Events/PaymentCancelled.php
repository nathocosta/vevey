<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The shop cancelled an open charge and the provider confirmed it no longer accepts payment.
 */
final readonly class PaymentCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
    ) {}
}
