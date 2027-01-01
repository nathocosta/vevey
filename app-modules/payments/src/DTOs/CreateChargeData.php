<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * Asks for a charge of an order at the provider. The amount is the order's to decide: payments does not know orders.
 * `expiresAt` is when a Pix stops accepting payment (before the stock reservation ends, ADR 2); null for a card.
 */
final readonly class CreateChargeData
{
    public function __construct(
        public string $orderId,
        public Money $amount,
        public PaymentMethod $method,
        public ?CarbonImmutable $expiresAt = null,
        public ?string $description = null,
    ) {}
}
