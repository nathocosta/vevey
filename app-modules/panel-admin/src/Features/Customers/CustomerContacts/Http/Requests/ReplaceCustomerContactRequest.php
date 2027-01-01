<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\ContactRule;

final class ReplaceCustomerContactRequest extends FormRequest
{
    public function authorize(#[RouteParameter('identity')] CustomerIdentity $identity, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $identity);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(#[RouteParameter('identity')] CustomerIdentity $identity): array
    {
        return [
            'value' => ['required', 'string', 'max:255', new ContactRule($identity->type)],
            'source' => ['required', Rule::enum(ContactSource::class)],
        ];
    }

    public function toDto(CustomerIdentity $identity): ReplaceContactData
    {
        return new ReplaceContactData($identity->id, $this->safe()->string('value')->toString(), ContactSource::from($this->safe()->string('source')->toString()));
    }
}
