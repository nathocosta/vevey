<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Checkout\Http\Controllers;

use App\Enums\Tone;
use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\Exceptions\OrderAlreadyPlaced;
use Vevey\Orders\Exceptions\PaymentWindowClosed;
use Vevey\Orders\Exceptions\PriceChanged;
use Vevey\Orders\Exceptions\ProductsUnavailable;
use Vevey\PanelSite\Features\Sales\Cart\Queries\CartQuery;
use Vevey\PanelSite\Features\Sales\Checkout\Data\BuyerFormData;
use Vevey\PanelSite\Features\Sales\Checkout\Http\Requests\PlaceSiteOrderRequest;
use Vevey\PanelSite\Features\Sales\Checkout\Http\Requests\ShowCheckoutRequest;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;
use Vevey\PanelSite\Shared\Support\CustomerOrders;
use Vevey\Payments\Exceptions\NoPaymentProvider;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;

/**
 * The order id is made by the screen when it opens, so the same checkout sent twice places one order (ADR 4).
 */
final readonly class CheckoutController
{
    use FlashesToast;

    public function create(ShowCheckoutRequest $request, CartQuery $cart): Response|RedirectResponse
    {
        $data = $cart->get();

        if (! $data->canCheckOut) {
            return to_route('site.cart.show');
        }

        return Inertia::render('checkout/create', [
            'cart' => $data,
            'buyer' => BuyerFormData::fromModel(CurrentCustomer::getOrFail()),
        ]);
    }

    public function store(PlaceSiteOrderRequest $request, Cart $cart, CustomerOrders $orders, PlaceOrder $placeOrder): RedirectResponse
    {
        $orderId = $request->orderId();

        // The first submit got through and emptied the cart, but its answer never reached the screen. With the cart still full
        // it stopped halfway, maybe before the Pix, and PlaceOrder takes it from there.
        if ($cart->quantities() === []) {
            return $orders->has($orderId) ? to_route('site.orders.show', $orderId) : to_route('site.cart.show');
        }

        try {
            $placeOrder->handle($request->toDto($cart));
        } catch (PriceChanged) {
            return back()->withErrors(['total' => __('panel-site::checkout.price_changed')]);
        } catch (InsufficientStock|ProductsUnavailable) {
            $this->toast(__('panel-site::checkout.stock_changed'), Tone::Warning, __('panel-site::checkout.stock_changed_body'));

            return to_route('site.cart.show');
        } catch (OrderAlreadyPlaced) {
            $this->toast(__('panel-site::checkout.already_placed'), Tone::Warning, __('panel-site::checkout.already_placed_body'));

            return to_route('site.orders.index');
        } catch (NoPaymentProvider $missing) {
            // The order is saved and waits for its charge, so the customer goes to it; the team has to know.
            report($missing);
        } catch (PaymentWindowClosed) {
            // The same order again, too late to pay it. The cart stays, to order again.
            return to_route('site.orders.show', $orderId);
        } catch (OrderAlreadyPaid) {
            // The same order again: its page tells how it stands.
        }

        $cart->clear();

        return to_route('site.orders.show', $orderId);
    }
}
