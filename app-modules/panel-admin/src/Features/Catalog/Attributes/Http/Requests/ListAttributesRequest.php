<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\Models\Attribute;

final class ListAttributesRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('viewAny', Attribute::class);
    }
}
