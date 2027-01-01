<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests;

use App\Support\DomainText;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\Enums\ContactType;
use Vevey\PanelSite\Shared\Support\ContactRule;

final class SendPasswordLinkRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'max:' . DomainText::MAX, new ContactRule(ContactType::Email)]];
    }

    public function email(): string
    {
        return $this->safe()->string('email')->toString();
    }
}
