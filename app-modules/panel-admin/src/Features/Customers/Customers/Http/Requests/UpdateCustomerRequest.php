<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\DTOs\UpdateCustomerData;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CpfRule;

/**
 * Name and CPF only: the login email belongs to the customer, who changes it in the store.
 */
final class UpdateCustomerRequest extends FormRequest
{
    public function authorize(#[RouteParameter('customer')] Customer $customer, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $customer);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['nullable', 'string', 'max:20', new CpfRule],
        ];
    }

    public function toDto(Customer $customer): UpdateCustomerData
    {
        return new UpdateCustomerData($customer->id, $this->safe()->string('name')->toString(), $this->safe()->string('cpf')->toString() ?: null);
    }
}
