<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListProductsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
