<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Customers\DTOs\AddContactData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\ContactRule;

final class AddCustomerContactRequest extends FormRequest
{
    public function authorize(#[RouteParameter('customer')] Customer $customer, #[CurrentUser] User $user): bool
    {
        return $user->can('view', $customer) && $user->can('create', CustomerIdentity::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ContactType::class)],
            'value' => ['required', 'string', 'max:255', new ContactRule($this->enum('type', ContactType::class))],
            'source' => ['required', Rule::enum(ContactSource::class)],
            'make_primary' => ['boolean'],
        ];
    }

    public function toDto(Customer $customer): AddContactData
    {
        $input = $this->safe();

        return new AddContactData(
            customerId: $customer->id,
            type: ContactType::from($input->string('type')->toString()),
            value: $input->string('value')->toString(),
            source: ContactSource::from($input->string('source')->toString()),
            makePrimary: $input->boolean('make_primary'),
        );
    }
}
