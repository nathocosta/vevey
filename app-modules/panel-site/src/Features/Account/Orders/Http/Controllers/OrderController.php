<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Http\Controllers;

use App\Enums\Tone;
use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Orders\Actions\CancelOrderForBuyer;
use Vevey\Orders\Exceptions\CancellationRefused;
use Vevey\Orders\Models\Order;
use Vevey\PanelSite\Features\Account\Orders\Http\Requests\CancelOwnOrderRequest;
use Vevey\PanelSite\Features\Account\Orders\Http\Requests\ListOwnOrdersRequest;
use Vevey\PanelSite\Features\Account\Orders\Http\Requests\ShowOwnOrderRequest;
use Vevey\PanelSite\Features\Account\Orders\Queries\SiteOrderDetailQuery;
use Vevey\PanelSite\Features\Account\Orders\Queries\SiteOrderListQuery;

final readonly class OrderController
{
    use FlashesToast;

    public function index(ListOwnOrdersRequest $request, SiteOrderListQuery $orders): Response
    {
        return Inertia::render('orders/index', ['page' => $orders->page($request)]);
    }

    public function show(ShowOwnOrderRequest $request, Order $order, SiteOrderDetailQuery $detail): Response
    {
        return Inertia::render('orders/show', ['order' => $detail->for($order)]);
    }

    /**
     * The order is cancelled, not erased: it stays in the list.
     */
    public function destroy(CancelOwnOrderRequest $request, Order $order, CancelOrderForBuyer $cancel): RedirectResponse
    {
        try {
            $cancel->handle($order->id);
            $this->toast(__('panel-site::account.order_cancelled'));
        } catch (CancellationRefused) {
            $this->toast(__('panel-site::account.order_paid'), Tone::Warning, __('panel-site::account.order_paid_body'));
        }

        return to_route('site.orders.show', $order);
    }
}
