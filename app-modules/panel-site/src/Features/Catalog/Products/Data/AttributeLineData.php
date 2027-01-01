<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\AttributeValue;

final class AttributeLineData extends Data
{
    public function __construct(
        public string $name,
        public string $value,
    ) {}

    public static function fromModel(AttributeValue $value): self
    {
        return new self($value->attribute->name, $value->value);
    }
}
