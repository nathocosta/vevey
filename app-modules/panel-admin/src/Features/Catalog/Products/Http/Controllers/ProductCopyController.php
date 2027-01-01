<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Vevey\Catalog\Actions\DuplicateProduct;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\DuplicateProductRequest;
use Vevey\PanelAdmin\Features\Catalog\Support\CatalogRefusal;

/**
 * "Duplicar produto" (ADR 6): registers the next color of a product in series, and opens the copy.
 */
final readonly class ProductCopyController
{
    use FlashesToast;

    public function store(DuplicateProductRequest $request, Product $product, DuplicateProduct $duplicate): RedirectResponse
    {
        try {
            $copyId = $duplicate->handle($product->id, $request->toDto());
        } catch (DomainException $domainException) {
            return back()->withErrors(CatalogRefusal::errors($domainException));
        }

        $this->toast(__('panel-admin::catalog.products.duplicated'));

        return to_route('admin.products.edit', $copyId);
    }
}
