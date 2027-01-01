<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Controllers;

use App\Data\Support\OptionData;
use App\Enums\Tone;
use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\Exceptions\OrderAlreadyPlaced;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Requests\CreateCounterSaleRequest;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Requests\NewCounterSaleRequest;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Support\CounterSaleMessage;
use Vevey\PanelAdmin\Support\Reais;
use Vevey\Payments\Enums\PaymentMethod;

/**
 * "Balcão" (ADR 5): the customer pays and takes the goods now. The order id is made by the screen when it opens
 * and changes only after a sale, so the same sale sent twice is recorded once.
 */
final readonly class PointOfSaleController
{
    use FlashesToast;

    public function create(NewCounterSaleRequest $request): Response
    {
        return Inertia::render('point-of-sale/create', [
            'walkInCustomer' => __('panel-admin::orders.pos.walk_in'),
            'paymentMethods' => OptionData::allOf(PaymentMethod::class),
            'maxQuantity' => PlaceOrder::MAX_QUANTITY,
        ]);
    }

    public function store(CreateCounterSaleRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $sale = $request->toDto();

        try {
            $order = $placeOrder->handle($sale)->order;
        } catch (OrderAlreadyPlaced) {
            // The first submit was recorded but its answer never got here, and the form was changed since.
            $this->toast(
                __('panel-admin::orders.pos.already_recorded'),
                Tone::Warning,
                __('panel-admin::orders.pos.already_recorded_body'),
                route('admin.orders.show', $sale->orderId),
                __('panel-admin::orders.see_order'),
            );

            return to_route('admin.point-of-sale.create');
        } catch (DomainException $refusal) {
            return back()->withErrors(['sale' => CounterSaleMessage::for($refusal)]);
        }

        $this->toast(
            __('panel-admin::orders.pos.done', ['number' => $order->number, 'total' => Reais::format($order->total)]),
            href: route('admin.orders.show', $order->id),
            linkLabel: __('panel-admin::orders.see_order'),
        );

        return to_route('admin.point-of-sale.create');
    }
}
