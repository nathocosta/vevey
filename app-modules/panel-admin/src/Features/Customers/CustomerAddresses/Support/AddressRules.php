<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Support;

use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Enums\BrazilianState;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

final class AddressRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function all(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['required', 'string', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:255'],
            'complement' => ['nullable', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::enum(BrazilianState::class)],
            'is_default' => ['boolean'],
        ];
    }

    public static function toDto(ValidatedInput $input, Customer $customer, ?CustomerAddress $address = null): SaveAddressData
    {
        return new SaveAddressData(
            customerId: $customer->id,
            zipCode: $input->string('zip_code')->toString(),
            street: $input->string('street')->toString(),
            number: $input->string('number')->toString(),
            district: $input->string('district')->toString(),
            city: $input->string('city')->toString(),
            state: $input->string('state')->toString(),
            complement: $input->string('complement')->toString() ?: null,
            label: $input->string('label')->toString() ?: null,
            makeDefault: $input->boolean('is_default'),
            addressId: $address?->id,
        );
    }
}
