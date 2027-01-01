<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\Actions\DeleteCustomer;
use Vevey\Customers\Actions\RestoreCustomer;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\RestoreCustomersRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests\TrashCustomersRequest;

/**
 * Customers are never deleted for good (orders point to them): deleting sends them to the trash, restoring brings them
 * back.
 */
final readonly class CustomerTrashController
{
    use FlashesToast;

    public function store(TrashCustomersRequest $request, DeleteCustomer $delete): RedirectResponse
    {
        $ids = $request->ids();
        DB::transaction(static fn (): true => array_walk($ids, static fn (string $id) => $delete->handle($id)));

        return $this->back(trans_choice('panel-admin::customers.customers.trashed', count($ids)));
    }

    public function destroy(RestoreCustomersRequest $request, RestoreCustomer $restore): RedirectResponse
    {
        $ids = $request->ids();
        DB::transaction(static fn (): true => array_walk($ids, static fn (string $id) => $restore->handle($id)));

        return $this->back(trans_choice('panel-admin::customers.customers.restored', count($ids)));
    }
}
