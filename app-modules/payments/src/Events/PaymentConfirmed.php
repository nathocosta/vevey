<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * The money of a charge came in: the provider said so when asked, or the counter received it. Also announced for a
 * charge that had expired or been cancelled when the provider says it was paid after all (decided 2026-12-20), so a
 * listener must be idempotent and must not assume the order is still waiting.
 */
final readonly class PaymentConfirmed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $paymentId,
        public string $orderId,
        public Money $amount,
        public PaymentMethod $method,
        public CarbonImmutable $paidAt,
    ) {}
}
