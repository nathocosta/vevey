<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Attributes\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\AttributeValue;

final class AttributeValueRowData extends Data
{
    public function __construct(
        public string $id,
        public string $value,
        public string $slug,
    ) {}

    public static function fromModel(AttributeValue $value): self
    {
        return new self($value->id, $value->value, $value->slug);
    }
}
