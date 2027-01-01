<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Http\Controllers;

use App\Enums\Tone;
use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Vevey\Catalog\Actions\FindProductsForSale;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\PanelSite\Features\Sales\Cart\Http\Requests\AddCartItemRequest;
use Vevey\PanelSite\Features\Sales\Cart\Http\Requests\RemoveCartItemRequest;
use Vevey\PanelSite\Features\Sales\Cart\Http\Requests\UpdateCartItemRequest;
use Vevey\PanelSite\Shared\Support\Cart;

/**
 * The cart never asks for more than there is now. That is a courtesy to the customer: what decides is the reservation made
 * when the order is placed (ADR 2).
 */
final readonly class CartItemController
{
    use FlashesToast;

    public function __construct(private Cart $cart, private StockAvailability $stock) {}

    public function store(AddCartItemRequest $request, FindProductsForSale $products): RedirectResponse
    {
        $productId = $request->productId();
        $product = $products->handle([$productId])[$productId] ?? null;

        if ($product === null) {
            return $this->refused(__('panel-site::cart.not_for_sale'));
        }

        if (! $this->cart->has($productId) && $this->cart->isFull()) {
            return $this->refused(__('panel-site::cart.full'));
        }

        $available = $this->available($productId);

        if ($available < 1) {
            return $this->refused(__('panel-site::cart.sold_out', ['product' => $product->name]));
        }

        $wanted = $this->cart->quantity($productId) + $request->quantity();
        $this->cart->put($productId, min($wanted, $available));

        $this->toast(
            $wanted > $available ? trans_choice('panel-site::cart.only', $available) : __('panel-site::cart.added'),
            $wanted > $available ? Tone::Warning : Tone::Success,
            $product->name,
            route('site.cart.show'),
            __('panel-site::cart.see'),
        );

        return back();
    }

    public function update(UpdateCartItemRequest $request, string $productId): RedirectResponse
    {
        $available = $this->available($productId);
        $this->cart->put($productId, max(1, min($request->quantity(), $available)));

        if ($request->quantity() > $available && $available > 0) {
            $this->toast(trans_choice('panel-site::cart.only', $available), Tone::Warning);
        }

        return back();
    }

    public function destroy(RemoveCartItemRequest $request, string $productId): RedirectResponse
    {
        $this->cart->remove($productId);

        return back();
    }

    /**
     * For one order, which has its own limit however much there is.
     */
    private function available(string $productId): int
    {
        return min($this->stock->forProducts([$productId])[$productId]->available, PlaceOrder::MAX_QUANTITY);
    }
}
