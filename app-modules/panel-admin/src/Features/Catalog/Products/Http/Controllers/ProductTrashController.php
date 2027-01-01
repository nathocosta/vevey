<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Actions\DeleteProduct;
use Vevey\Catalog\Actions\RestoreProduct;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\RestoreProductsRequest;
use Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests\TrashProductsRequest;

/**
 * Products are never deleted for good, because order lines point to them (ADR 3): deleting sends them to the trash, and
 * restoring brings them back.
 */
final readonly class ProductTrashController
{
    use FlashesToast;

    public function store(TrashProductsRequest $request, DeleteProduct $delete): RedirectResponse
    {
        $ids = $request->ids();
        DB::transaction(static fn (): true => array_walk($ids, static fn (string $id) => $delete->handle($id)));

        return $this->back(trans_choice('panel-admin::catalog.products.trashed', count($ids)));
    }

    public function destroy(RestoreProductsRequest $request, RestoreProduct $restore): RedirectResponse
    {
        $ids = $request->ids();
        DB::transaction(static fn (): true => array_walk($ids, static fn (string $id) => $restore->handle($id)));

        return $this->back(trans_choice('panel-admin::catalog.products.restored', count($ids)));
    }
}
