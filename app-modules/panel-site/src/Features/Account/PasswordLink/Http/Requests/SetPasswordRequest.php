<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests;

use App\Support\DomainText;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\DTOs\SetPasswordData;
use Vevey\PanelSite\Shared\Support\NewPasswordRules;

final class SetPasswordRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:' . DomainText::MAX],
            'password' => NewPasswordRules::all(),
        ];
    }

    public function toDto(string $token): SetPasswordData
    {
        $input = $this->safe();

        return new SetPasswordData($input->string('email')->toString(), $token, $input->string('password')->toString());
    }
}
