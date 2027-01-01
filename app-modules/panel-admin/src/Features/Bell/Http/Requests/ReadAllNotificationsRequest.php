<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReadAllNotificationsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
