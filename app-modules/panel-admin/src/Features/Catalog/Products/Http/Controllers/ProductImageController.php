<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Vevey\Catalog\Actions\AddProductImages;
use Vevey\Catalog\Actions\DeleteProductImage;
use Vevey\Catalog\Actions\ReorderProductImages;
use Vevey\Catalog\Exceptions\TooManyImages;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\AddProductImagesRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\DeleteProductImageRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\ReorderProductImagesRequest;
use Vevey\PanelAdmin\Features\Catalog\Support\CatalogRefusal;

final readonly class ProductImageController
{
    use FlashesToast;

    public function store(AddProductImagesRequest $request, Product $product, AddProductImages $add): RedirectResponse
    {
        try {
            $add->handle($product->id, $request->images());
        } catch (TooManyImages $tooManyImages) {
            return back()->withErrors(CatalogRefusal::errors($tooManyImages));
        }

        return $this->back(__('panel-admin::catalog.products.images_added'));
    }

    public function update(ReorderProductImagesRequest $request, Product $product, ReorderProductImages $reorder): RedirectResponse
    {
        $reorder->handle($product->id, $request->ids());

        return back();
    }

    public function destroy(DeleteProductImageRequest $request, Product $product, string $image, DeleteProductImage $delete): RedirectResponse
    {
        $delete->handle($product->id, $image);

        return $this->back(__('panel-admin::catalog.products.image_deleted'));
    }
}
