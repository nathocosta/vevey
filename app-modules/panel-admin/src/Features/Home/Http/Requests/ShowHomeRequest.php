<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Home\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ShowHomeRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
