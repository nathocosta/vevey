<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Category;

/**
 * Puts the categories in the order given. One created meanwhile, and so not in the list, goes to the end.
 */
final class ReorderCategories
{
    /**
     * @param  list<string>  $categoryIds
     */
    public function handle(array $categoryIds): void
    {
        DB::transaction(function () use ($categoryIds): void {
            $position = array_flip($categoryIds);

            Category::query()->orderBy('id')->lockForUpdate()->get()
                ->sortBy(fn (Category $category): array => [$position[$category->id] ?? count($position), $category->position])
                ->values()
                ->each(fn (Category $category, int $index): bool => $category->position === $index || $category->update(['position' => $index]));
        });
    }
}
