<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Vevey\Customers\DTOs\ContactItemData;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\ContactRule;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CpfRule;

final class CreateCustomerRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Customer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['nullable', 'string', 'max:20', new CpfRule],
            'email' => ['nullable', 'string', 'max:255', new ContactRule(ContactType::Email)],
            'source' => ['required', Rule::enum(ContactSource::class)],
            'contacts' => ['present', 'array', 'list', 'max:20'],
            'contacts.*.type' => ['required', Rule::enum(ContactType::class)],
            'contacts.*.value' => Rule::forEach(fn (mixed $value, string $attribute): array => [
                'required', 'string', 'max:255', new ContactRule($this->enum(Str::beforeLast($attribute, '.') . '.type', ContactType::class)),
            ]),
        ];
    }

    public function toDto(): RegisterCustomerData
    {
        /** @var array{name: string, cpf?: string|null, email?: string|null, source: string, contacts: list<array{type: string, value: string}>} $data */
        $data = $this->safe()->all();

        return new RegisterCustomerData(
            name: $data['name'],
            source: ContactSource::from($data['source']),
            cpf: $data['cpf'] ?? null,
            email: $data['email'] ?? null,
            contacts: array_map(static fn (array $contact): ContactItemData => new ContactItemData(ContactType::from($contact['type']), $contact['value']), $data['contacts']),
        );
    }
}
