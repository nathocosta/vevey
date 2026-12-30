<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\PaymentRefundStatus;

/**
 * One refund of a charge as the provider reports it. `reference` is the id of our refund row when the refund was asked
 * through the system (the provider echoes it back); null for one made at the provider directly.
 */
final readonly class ProviderRefundData
{
    public function __construct(
        public string $providerRefundId,
        public Money $amount,
        public PaymentRefundStatus $status,
        public ?string $reference = null,
        public ?CarbonImmutable $refundedAt = null,
    ) {}
}
