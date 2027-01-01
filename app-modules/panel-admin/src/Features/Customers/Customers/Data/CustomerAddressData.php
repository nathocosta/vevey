<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Data;

use Spatie\LaravelData\Data;
use Vevey\Customers\Models\CustomerAddress;

final class CustomerAddressData extends Data
{
    public function __construct(
        public string $id,
        public ?string $label,
        public string $zipCode,
        public string $street,
        public string $number,
        public ?string $complement,
        public string $district,
        public string $city,
        public string $state,
        public bool $isDefault,
    ) {}

    public static function fromModel(CustomerAddress $address): self
    {
        return new self(
            id: $address->id,
            label: $address->label,
            zipCode: $address->zip_code,
            street: $address->street,
            number: $address->number,
            complement: $address->complement,
            district: $address->district,
            city: $address->city,
            state: $address->state->value,
            isDefault: $address->is_default,
        );
    }
}
