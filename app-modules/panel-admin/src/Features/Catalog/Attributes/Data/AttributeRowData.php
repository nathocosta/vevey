<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Attribute;

final class AttributeRowData extends Data
{
    /**
     * @param  array<int, AttributeValueRowData>  $values
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public array $values,
    ) {}

    public static function fromModel(Attribute $attribute): self
    {
        return new self(
            id: $attribute->id,
            name: $attribute->name,
            slug: $attribute->slug,
            values: array_values($attribute->values->map(AttributeValueRowData::fromModel(...))->all()),
        );
    }
}
