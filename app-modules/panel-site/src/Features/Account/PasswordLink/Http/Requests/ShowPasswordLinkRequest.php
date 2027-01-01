<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ShowPasswordLinkRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
