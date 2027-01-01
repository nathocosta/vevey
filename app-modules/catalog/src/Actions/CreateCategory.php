<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\CategoryNestingRefused;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Support\CategoryWriter;

/**
 * Adds a category after the ones that exist; ReorderCategories changes the order.
 */
final readonly class CreateCategory
{
    public function __construct(private CategoryWriter $writer) {}

    /**
     * @return string the id of the new category
     *
     * @throws AlreadyInCatalog|CategoryNestingRefused
     */
    public function handle(SaveCategoryData $data): string
    {
        $last = Category::query()->max('position');

        return $this->writer->save(new Category(['position' => is_numeric($last) ? (int) $last + 1 : 0]), $data)->id;
    }
}
