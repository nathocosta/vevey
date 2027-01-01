<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SuggestProductsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }

    public function search(): string
    {
        return $this->safe()->string('search')->trim()->toString();
    }
}
