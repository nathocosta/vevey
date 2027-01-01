<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Models\Attribute;
use Vevey\PanelAdmin\Features\Catalog\Attributes\Support\AttributeRules;

final class UpdateAttributeRequest extends FormRequest
{
    public function authorize(#[RouteParameter('attribute')] Attribute $attribute, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $attribute);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(#[RouteParameter('attribute')] Attribute $attribute): array
    {
        return AttributeRules::all($attribute);
    }

    public function toDto(): SaveAttributeData
    {
        return AttributeRules::toDto($this->safe());
    }
}
