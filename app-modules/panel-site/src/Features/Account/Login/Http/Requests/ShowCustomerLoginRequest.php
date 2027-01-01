<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Login\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ShowCustomerLoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
