<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Vevey\Inventory\Actions\CountStock;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests\CountStockRequest;

/**
 * "Contagem": people type what they counted on the shelf, never the new balance (ADR 5); the difference becomes an
 * adjustment. The same submit twice adjusts once.
 */
final readonly class StockCountController
{
    use FlashesToast;

    public function store(CountStockRequest $request, CountStock $count): RedirectResponse
    {
        try {
            $count->handle($request->toDto());
        } catch (DomainException) {
            return back()->withErrors(['items' => __('panel-admin::inventory.refused_body')]);
        }

        return $this->back(__('panel-admin::inventory.count.done'));
    }
}
