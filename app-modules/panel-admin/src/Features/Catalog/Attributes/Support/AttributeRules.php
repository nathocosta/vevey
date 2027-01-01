<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Support;

use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;
use Vevey\Catalog\DTOs\AttributeValueItemData;
use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Support\CatalogSlug;

final class AttributeRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function all(?Attribute $attribute = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:' . CatalogSlug::PATTERN],
            'values' => ['present', 'array', 'list', 'max:500'],
            'values.*.id' => $attribute instanceof Attribute
                ? ['nullable', 'uuid', 'distinct', Rule::exists('attribute_values', 'id')->where('attribute_id', $attribute->id)]
                : ['prohibited'],
            'values.*.value' => ['required', 'string', 'max:255'],
            'values.*.slug' => ['required', 'string', 'max:255', 'distinct', 'regex:' . CatalogSlug::PATTERN],
        ];
    }

    public static function toDto(ValidatedInput $input): SaveAttributeData
    {
        /** @var array{name: string, slug: string, values: list<array{id?: string|null, value: string, slug: string}>} $data */
        $data = $input->all();

        return new SaveAttributeData(
            name: $data['name'],
            slug: $data['slug'],
            values: array_map(static fn (array $item): AttributeValueItemData => new AttributeValueItemData($item['value'], $item['slug'], $item['id'] ?? null), $data['values']),
        );
    }
}
