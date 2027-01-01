<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use App\Support\DomainText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\CategoryNestingRefused;
use Vevey\Catalog\Models\Category;

/**
 * The rules every write of a category follows. Internal to the module: callers use the Actions.
 */
final class CategoryWriter
{
    /**
     * @throws AlreadyInCatalog|CategoryNestingRefused
     */
    public function save(Category $category, SaveCategoryData $data): Category
    {
        $category->fill([
            'name' => DomainText::required('name', $data->name),
            'slug' => CatalogSlug::from($data->slug),
            'parent_id' => $data->parentId,
            'description' => DomainText::optional('description', $data->description, 65_535),
            'is_active' => $data->isActive,
        ]);
        $this->assertAvailable($category);

        try {
            DB::transaction(function () use ($category): void {
                // The parent and the category are locked, so neither becomes a subcategory or gets one meanwhile.
                Category::query()->whereKey(array_filter([$category->parent_id, $category->getKey()]))->orderBy('id')->lockForUpdate()->get();
                $category->save();
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->assertAvailable($category);

            throw $uniqueConstraintViolationException;
        }

        return $category;
    }

    private function assertAvailable(Category $category): void
    {
        $existing = Category::query()->where('slug', $category->slug)->whereKeyNot($category->getKey())->first();

        if ($existing instanceof Category) {
            throw new AlreadyInCatalog('slug', $category->slug, $existing->name);
        }
    }
}
