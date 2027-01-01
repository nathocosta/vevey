<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\Models\StockLevel;
use Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests\SetReorderPointRequest;

final readonly class ReorderPointController
{
    use FlashesToast;

    public function update(SetReorderPointRequest $request, StockLevel $level, SetReorderPoint $setReorderPoint): RedirectResponse
    {
        $setReorderPoint->handle($level->product_id, $request->reorderPoint());

        return $this->back(__('panel-admin::inventory.reorder_point_saved'));
    }
}
