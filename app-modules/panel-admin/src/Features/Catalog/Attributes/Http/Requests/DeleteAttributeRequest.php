<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\Models\Attribute;

final class DeleteAttributeRequest extends FormRequest
{
    public function authorize(#[RouteParameter('attribute')] Attribute $attribute, #[CurrentUser] User $user): bool
    {
        return $user->can('delete', $attribute);
    }
}
