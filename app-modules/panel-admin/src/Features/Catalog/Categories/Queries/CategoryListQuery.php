<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Queries;

use Vevey\Catalog\Models\Category;
use Vevey\PanelAdmin\Features\Catalog\Categories\Data\CategoryRowData;

final readonly class CategoryListQuery
{
    /**
     * Every category in the order of the shop, each one followed by its subcategories.
     *
     * @return list<CategoryRowData>
     */
    public function all(): array
    {
        $byParent = Category::query()->withCount('products')->orderBy('position')->orderBy('name')->get()->groupBy('parent_id');
        $rows = [];

        foreach ($byParent->get('', []) as $category) {
            $children = $byParent->get($category->id, collect());
            $rows[] = CategoryRowData::fromModel($category, count($children) > 0);

            foreach ($children as $child) {
                $rows[] = CategoryRowData::fromModel($child, false);
            }
        }

        return $rows;
    }
}
