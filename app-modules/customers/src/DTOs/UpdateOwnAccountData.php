<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

/**
 * What a customer may change about themselves in the store, as typed. A blank phone takes the current one out of use.
 */
final readonly class UpdateOwnAccountData
{
    public function __construct(
        public string $customerId,
        public string $name,
        public ?string $phone = null,
    ) {}
}
