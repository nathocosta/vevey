<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Vevey\Orders\Actions\TakeStockOfPaidOrder;
use Vevey\Orders\Exceptions\StockDecisionRefused;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests\TakeOrderStockRequest;

/**
 * "Entregar mesmo assim": the order was paid after its reservation expired, and the owner checked the shelf (ADR 2).
 */
final readonly class OrderStockController
{
    use FlashesToast;

    public function store(TakeOrderStockRequest $request, Order $order, TakeStockOfPaidOrder $takeStock, #[CurrentUser] User $user): RedirectResponse
    {
        try {
            $takeStock->handle($order->id, $user->id);
        } catch (StockDecisionRefused) {
            return $this->refused(__('panel-admin::orders.refused.title'), __('panel-admin::orders.refused.changed'));
        }

        return $this->back(__('panel-admin::orders.take_stock.done'));
    }
}
