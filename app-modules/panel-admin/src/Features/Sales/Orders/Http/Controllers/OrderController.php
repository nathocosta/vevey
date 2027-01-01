<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers;

use App\Data\Support\OptionData;
use App\Data\Support\PageData;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests\ListOrdersRequest;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests\ShowOrderRequest;
use Vevey\PanelAdmin\Features\Sales\Orders\Queries\OrderDetailQuery;
use Vevey\PanelAdmin\Features\Sales\Orders\Queries\OrderListQuery;

final readonly class OrderController
{
    public function index(ListOrdersRequest $request, OrderListQuery $orders, #[CurrentUser] User $user): Response
    {
        return Inertia::render('orders/index', [
            'page' => fn (): PageData => $orders->page($request),
            'paymentStatuses' => fn (): array => OptionData::allOf(OrderPaymentStatus::class),
            'fulfillmentStatuses' => fn (): array => OptionData::allOf(FulfillmentStatus::class),
            'channels' => fn (): array => OptionData::allOf(OrderChannel::class),
            'deliveryMethods' => fn (): array => OptionData::allOf(DeliveryMethod::class),
            'canSell' => fn (): bool => $user->can('create', Order::class),
        ]);
    }

    public function show(ShowOrderRequest $request, Order $order, OrderDetailQuery $detail, #[CurrentUser] User $user): Response
    {
        return Inertia::render('orders/show', ['order' => $detail->for($order, $user)]);
    }
}
