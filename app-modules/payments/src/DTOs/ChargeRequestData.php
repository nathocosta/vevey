<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * What a gateway needs to open a charge. `paymentId` goes to the provider as the external reference.
 */
final readonly class ChargeRequestData
{
    public function __construct(
        public string $paymentId,
        public Money $amount,
        public PaymentMethod $method,
        public ?CarbonImmutable $expiresAt,
        public ?string $description,
    ) {}
}
