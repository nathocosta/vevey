<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Support;

use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;
use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Support\CatalogSlug;

final class CategoryRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function all(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:' . CatalogSlug::PATTERN],
            'parent_id' => ['nullable', 'uuid', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public static function toDto(ValidatedInput $input): SaveCategoryData
    {
        return new SaveCategoryData(
            name: $input->string('name')->toString(),
            slug: $input->string('slug')->toString(),
            parentId: $input->string('parent_id')->toString() ?: null,
            description: $input->string('description')->toString() ?: null,
            isActive: $input->boolean('is_active'),
        );
    }
}
