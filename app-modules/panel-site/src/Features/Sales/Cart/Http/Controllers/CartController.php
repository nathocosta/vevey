<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Vevey\PanelSite\Features\Sales\Cart\Http\Requests\ShowCartRequest;
use Vevey\PanelSite\Features\Sales\Cart\Queries\CartQuery;

final readonly class CartController
{
    public function show(ShowCartRequest $request, CartQuery $cart): Response
    {
        return Inertia::render('cart/show', ['cart' => $cart->get()]);
    }
}
