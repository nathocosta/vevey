<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Support\AddressRules;

final class CreateCustomerAddressRequest extends FormRequest
{
    public function authorize(#[RouteParameter('customer')] Customer $customer, #[CurrentUser] User $user): bool
    {
        return $user->can('view', $customer) && $user->can('create', CustomerAddress::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return AddressRules::all();
    }

    public function toDto(Customer $customer): SaveAddressData
    {
        return AddressRules::toDto($this->safe(), $customer);
    }
}
