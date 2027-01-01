<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Models\Attribute;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Support\AttributeRules;

final class CreateAttributeRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Attribute::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return AttributeRules::all();
    }

    public function toDto(): SaveAttributeData
    {
        return AttributeRules::toDto($this->safe());
    }
}
