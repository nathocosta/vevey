<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Login\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Features\Account\Login\Http\Requests\CustomerLoginRequest;
use Vevey\PanelSite\Features\Account\Login\Http\Requests\CustomerLogoutRequest;
use Vevey\PanelSite\Features\Account\Login\Http\Requests\ShowCustomerLoginRequest;
use Vevey\PanelSite\Shared\Support\AfterSignIn;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final readonly class CustomerLoginController
{
    public function create(ShowCustomerLoginRequest $request, AfterSignIn $afterSignIn): Response|RedirectResponse
    {
        return CurrentCustomer::get() instanceof Customer ? to_route('site.orders.index') : Inertia::render('login/create', ['isBuying' => $afterSignIn->isCheckout()]);
    }

    public function store(CustomerLoginRequest $request, AfterSignIn $afterSignIn): RedirectResponse
    {
        $request->authenticate();

        return $afterSignIn->redirect();
    }

    /**
     * Only what belongs to the customer leaves the session, which may also hold a staff login of the same browser.
     */
    public function destroy(CustomerLogoutRequest $request, Cart $cart, AfterSignIn $afterSignIn): RedirectResponse
    {
        Auth::guard(CurrentCustomer::GUARD)->logout();
        $cart->clear();
        $afterSignIn->forget();
        $request->session()->regenerate(true);

        return to_route('site.home');
    }
}
