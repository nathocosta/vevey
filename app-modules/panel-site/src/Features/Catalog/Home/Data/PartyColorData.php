<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Home\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\AttributeValue;

final class PartyColorData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
    ) {}

    public static function fromModel(AttributeValue $value): self
    {
        return new self($value->slug, $value->value);
    }
}
