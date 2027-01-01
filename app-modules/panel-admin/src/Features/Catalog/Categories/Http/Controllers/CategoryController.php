<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Categories\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use DomainException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Catalog\Actions\CreateCategory;
use Vevey\Catalog\Actions\DeleteCategory;
use Vevey\Catalog\Actions\UpdateCategory;
use Vevey\Catalog\Exceptions\CategoryInUse;
use Vevey\Catalog\Models\Category;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests\CreateCategoryRequest;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests\DeleteCategoryRequest;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests\ListCategoriesRequest;
use Vevey\PanelAdmin\Features\Catalog\Categories\Http\Requests\UpdateCategoryRequest;
use Vevey\PanelAdmin\Features\Catalog\Categories\Queries\CategoryListQuery;
use Vevey\PanelAdmin\Features\Catalog\Support\CatalogRefusal;

final readonly class CategoryController
{
    use FlashesToast;

    public function index(ListCategoriesRequest $request, CategoryListQuery $categories, #[CurrentUser] User $user): Response
    {
        return Inertia::render('categories/index', [
            'categories' => $categories->all(),
            'can' => [
                'create' => $user->can('create', Category::class),
                'update' => $user->can('update', Category::class),
                'reorder' => $user->can('reorder', Category::class),
                'delete' => $user->can('delete', Category::class),
            ],
        ]);
    }

    public function store(CreateCategoryRequest $request, CreateCategory $create): RedirectResponse
    {
        try {
            $create->handle($request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        return $this->back(__('panel-admin::catalog.categories.created'));
    }

    public function update(UpdateCategoryRequest $request, Category $category, UpdateCategory $update): RedirectResponse
    {
        try {
            $update->handle($category->id, $request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        return $this->back(__('panel-admin::catalog.categories.saved'));
    }

    public function destroy(DeleteCategoryRequest $request, Category $category, DeleteCategory $delete): RedirectResponse
    {
        try {
            $delete->handle($category->id);
        } catch (CategoryInUse $categoryInUse) {
            return $this->refused(__('panel-admin::actions.deletion_blocked'), CatalogRefusal::categoryInUse($categoryInUse));
        }

        return $this->back(__('panel-admin::catalog.categories.deleted'));
    }
}
