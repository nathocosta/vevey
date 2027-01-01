<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Vevey\Orders\Actions\MoveOrderFulfillment;
use Vevey\Orders\Exceptions\FulfillmentStepRefused;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests\AdvanceOrderRequest;

/**
 * Takes the order to its next step of separation and delivery. The step comes from the screen, so two people on the same
 * order, or a double click, never skip one.
 */
final readonly class OrderFulfillmentController
{
    use FlashesToast;

    public function update(AdvanceOrderRequest $request, Order $order, MoveOrderFulfillment $move, #[CurrentUser] User $user): RedirectResponse
    {
        try {
            $moved = $move->handle($order->id, $request->to(), $user->id, $request->trackingCode());
        } catch (FulfillmentStepRefused) {
            return $this->refused(__('panel-admin::orders.refused.title'), __('panel-admin::orders.refused.changed'));
        }

        return $this->back(__('panel-admin::orders.advance.done', ['status' => $moved->fulfillmentStatus->getLabel()]));
    }
}
