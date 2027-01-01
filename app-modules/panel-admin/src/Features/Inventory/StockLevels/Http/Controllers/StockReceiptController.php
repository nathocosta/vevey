<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests\ReceiveStockRequest;

/**
 * "Entrada": goods that arrived (supplier invoice or kitchen production). The operation id is made when the form opens, so
 * submitting it twice is recorded once.
 */
final readonly class StockReceiptController
{
    use FlashesToast;

    public function store(ReceiveStockRequest $request, ReceiveStock $receive): RedirectResponse
    {
        try {
            $receive->handle($request->toDto());
        } catch (DomainException) {
            return back()->withErrors(['items' => __('panel-admin::inventory.refused_body')]);
        }

        return $this->back(__('panel-admin::inventory.receive.done'));
    }
}
