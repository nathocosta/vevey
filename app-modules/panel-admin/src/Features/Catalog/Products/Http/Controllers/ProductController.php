<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers;

use App\Data\Support\PageData;
use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use DomainException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Catalog\Actions\CreateProduct;
use Vevey\Catalog\Actions\UpdateProduct;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Data\ProductFormData;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\CreateProductRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\EditProductRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\ListProductsRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\NewProductRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\UpdateProductRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Queries\ProductFormQuery;
use Vevey\PanelAdmin\Features\Catalog\Products\Queries\ProductListQuery;
use Vevey\PanelAdmin\Features\Catalog\Support\CatalogRefusal;

final readonly class ProductController
{
    use FlashesToast;

    public function index(ListProductsRequest $request, ProductListQuery $products, #[CurrentUser] User $user): Response
    {
        return Inertia::render('products/index', [
            'page' => fn (): PageData => $products->page($request),
            'categories' => fn (): array => $products->categoryOptions(),
            'can' => fn (): array => [
                'create' => $user->can('create', Product::class),
                'update' => $user->can('update', Product::class),
                'duplicate' => $user->can('replicate', Product::class),
                'delete' => $user->can('delete', Product::class),
                'deleteMany' => $user->can('deleteAny', Product::class),
                'restore' => $user->can('restore', Product::class),
                'restoreMany' => $user->can('restoreAny', Product::class),
            ],
        ]);
    }

    public function create(NewProductRequest $request, ProductFormQuery $form): Response
    {
        return Inertia::render('products/create', $form->options());
    }

    public function store(CreateProductRequest $request, CreateProduct $create): RedirectResponse
    {
        try {
            $productId = $create->handle($request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        $this->toast(__('panel-admin::catalog.products.created'), description: __('panel-admin::catalog.products.created_body'));

        return to_route('admin.products.edit', $productId);
    }

    public function edit(EditProductRequest $request, Product $product, ProductFormQuery $form, #[CurrentUser] User $user): Response
    {
        return Inertia::render('products/edit', [
            'product' => fn (): ProductFormData => ProductFormData::fromModel($product),
            'images' => fn (): array => $form->images($product),
            'maxImages' => Product::MAX_IMAGES,
            'can' => [
                'duplicate' => $user->can('replicate', $product),
                'delete' => $user->can('delete', $product),
                'restore' => $user->can('restore', $product),
            ],
            ...$form->options(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProduct $update): RedirectResponse
    {
        try {
            $update->handle($product->id, $request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        return $this->back(__('panel-admin::catalog.products.saved'));
    }
}
