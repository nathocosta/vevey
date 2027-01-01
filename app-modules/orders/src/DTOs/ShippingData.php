<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

use Brick\Money\Money;
use Vevey\Customers\Enums\BrazilianState;

/**
 * Where the order goes and what it costs to send, copied into the order (ADR 4). The cost is the caller's to say:
 * shipping is not calculated for now (decided 2026-11-09).
 */
final readonly class ShippingData
{
    public function __construct(
        public Money $cost,
        public string $zipCode,
        public string $street,
        public string $number,
        public string $district,
        public string $city,
        public BrazilianState $state,
        public ?string $complement = null,
        public ?string $method = null,
    ) {}
}
