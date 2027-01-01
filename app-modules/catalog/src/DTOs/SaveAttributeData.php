<?php

declare(strict_types=1);

namespace Vevey\Catalog\DTOs;

final readonly class SaveAttributeData
{
    /**
     * @param  list<AttributeValueItemData>  $values  all the values the attribute ends up with: one left out is removed
     */
    public function __construct(
        public string $name,
        public string $slug,
        public array $values = [],
    ) {}
}
