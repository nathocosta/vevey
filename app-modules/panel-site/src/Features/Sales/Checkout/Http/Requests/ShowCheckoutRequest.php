<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Checkout\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ShowCheckoutRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
