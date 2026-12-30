<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A charge ran out of time unpaid, as the provider confirmed: the order may release what it held.
 */
final readonly class PaymentExpired implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
    ) {}
}
