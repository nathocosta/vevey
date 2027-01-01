<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Category;

/**
 * `group` is the name of the category above it, or null when it is at the top.
 */
final class StoreCategoryData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $group,
        public ?string $groupSlug,
    ) {}

    public static function fromModel(Category $category): self
    {
        return new self($category->slug, $category->name, $category->parent?->name, $category->parent?->slug);
    }
}
