<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Category;

final class CategoryRowData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public ?string $parentId,
        public ?string $description,
        public bool $isActive,
        public int $productsCount,
        public bool $hasSubcategories,
    ) {}

    public static function fromModel(Category $category, bool $hasSubcategories): self
    {
        return new self(
            id: $category->id,
            name: $category->name,
            slug: $category->slug,
            parentId: $category->parent_id,
            description: $category->description,
            isActive: $category->is_active,
            productsCount: (int) $category->getAttribute('products_count'),
            hasSubcategories: $hasSubcategories,
        );
    }
}
