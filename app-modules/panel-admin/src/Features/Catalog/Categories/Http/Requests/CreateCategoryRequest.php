<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Models\Category;
use Vevey\PanelAdmin\Features\Catalog\Categories\Support\CategoryRules;

final class CreateCategoryRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Category::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return CategoryRules::all();
    }

    public function toDto(): SaveCategoryData
    {
        return CategoryRules::toDto($this->safe());
    }
}
