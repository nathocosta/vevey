<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\Models\Category;

final class DeleteCategoryRequest extends FormRequest
{
    public function authorize(#[RouteParameter('category')] Category $category, #[CurrentUser] User $user): bool
    {
        return $user->can('delete', $category);
    }
}
