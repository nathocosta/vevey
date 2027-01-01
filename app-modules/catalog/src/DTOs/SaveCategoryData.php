<?php

declare(strict_types=1);

namespace Vevey\Catalog\DTOs;

final readonly class SaveCategoryData
{
    public function __construct(
        public string $name,
        public string $slug,
        public ?string $parentId = null,
        public ?string $description = null,
        public bool $isActive = true,
    ) {}
}
