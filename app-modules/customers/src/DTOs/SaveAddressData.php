<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\BrazilianState;

/**
 * An address to add to a customer (`addressId` null) or the new fields of one of their addresses.
 */
final readonly class SaveAddressData
{
    public function __construct(
        public string $customerId,
        public string $zipCode,
        public string $street,
        public string $number,
        public string $district,
        public string $city,
        public BrazilianState|string $state,
        public ?string $complement = null,
        public ?string $label = null,
        public bool $makeDefault = false,
        public ?string $addressId = null,
    ) {}
}
