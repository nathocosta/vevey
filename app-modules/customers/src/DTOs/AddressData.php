<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Models\CustomerAddress;

/**
 * A saved address as another module sees it, e.g. orders copying it into the shipping snapshot.
 */
final readonly class AddressData
{
    public function __construct(
        public string $id,
        public string $customerId,
        public ?string $label,
        public string $zipCode,
        public string $street,
        public string $number,
        public ?string $complement,
        public string $district,
        public string $city,
        public BrazilianState $state,
        public bool $isDefault,
    ) {}

    public static function fromModel(CustomerAddress $address): self
    {
        return new self(
            id: $address->id,
            customerId: $address->customer_id,
            label: $address->label,
            zipCode: $address->zip_code,
            street: $address->street,
            number: $address->number,
            complement: $address->complement,
            district: $address->district,
            city: $address->city,
            state: $address->state,
            isDefault: $address->is_default,
        );
    }
}
