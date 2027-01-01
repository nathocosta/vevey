<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\CategoryNestingRefused;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Support\CategoryWriter;

final readonly class UpdateCategory
{
    public function __construct(private CategoryWriter $writer) {}

    /**
     * @throws AlreadyInCatalog|CategoryNestingRefused
     */
    public function handle(string $categoryId, SaveCategoryData $data): void
    {
        $this->writer->save(Category::query()->findOrFail($categoryId), $data);
    }
}
