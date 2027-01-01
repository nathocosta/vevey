<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Exceptions\CategoryInUse;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;

/**
 * Deletes a category nothing points to. The foreign keys refuse what arrives between the check and the delete.
 */
final class DeleteCategory
{
    /**
     * How many products and subcategories the refusal names.
     */
    private const int NAMES = 5;

    /**
     * @throws CategoryInUse
     */
    public function handle(string $categoryId): void
    {
        DB::transaction(function () use ($categoryId): void {
            $category = Category::query()->lockForUpdate()->findOrFail($categoryId);
            // A product in the trash still holds the category and can come back.
            $products = $category->products()->withTrashed()->orderBy('name');
            $subcategories = $category->children()->orderBy('name');

            if ($products->exists() || $subcategories->exists()) {
                throw new CategoryInUse(
                    $category->name,
                    $products->count(),
                    array_values($products->limit(self::NAMES)->get()->map(fn (Product $product): string => $product->name)->all()),
                    $subcategories->count(),
                    array_values($subcategories->limit(self::NAMES)->get()->map(fn (Category $child): string => $child->name)->all()),
                );
            }

            $category->delete();
        });
    }
}
