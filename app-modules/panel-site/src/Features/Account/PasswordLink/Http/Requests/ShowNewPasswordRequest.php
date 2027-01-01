<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A link with something wrong opens the page that offers another one, so nothing is refused here.
 */
final class ShowNewPasswordRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function email(): string
    {
        $email = $this->query('email');

        return is_string($email) ? $email : '';
    }
}
