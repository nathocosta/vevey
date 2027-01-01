<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

/**
 * Who is buying, copied into the order as it is now (ADR 4). The site
 * needs `customerId`; the counter and WhatsApp may sell without one.
 */
final readonly class BuyerData
{
    public function __construct(
        public string $name,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $customerId = null,
    ) {}
}
