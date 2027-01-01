<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Registration\Http\Requests;

use App\Support\DomainText;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Vevey\Customers\DTOs\RegisterCustomerData;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\PanelSite\Shared\Support\ContactRule;

final class RegisterAccountRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:' . DomainText::MAX],
            'email' => ['required', 'string', 'max:' . DomainText::MAX, new ContactRule(ContactType::Email)],
            'password' => ['required', 'string', 'max:72', Password::min(8)],
        ];
    }

    public function toDto(): RegisterCustomerData
    {
        $input = $this->safe();

        return new RegisterCustomerData(
            name: $input->string('name')->toString(),
            source: ContactSource::Web,
            email: $input->string('email')->toString(),
            password: $input->string('password')->toString(),
        );
    }
}
