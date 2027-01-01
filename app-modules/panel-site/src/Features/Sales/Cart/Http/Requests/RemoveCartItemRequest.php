<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class RemoveCartItemRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
