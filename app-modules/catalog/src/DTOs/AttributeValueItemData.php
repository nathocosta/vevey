<?php

declare(strict_types=1);

namespace Vevey\Catalog\DTOs;

/**
 * A value of an attribute: an existing one with its `id`, or a new one without.
 */
final readonly class AttributeValueItemData
{
    public function __construct(
        public string $value,
        public string $slug,
        public ?string $id = null,
    ) {}
}
