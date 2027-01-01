<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Registration\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Customers\Actions\RegisterCustomer;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Features\Account\Registration\Http\Requests\RegisterAccountRequest;
use Vevey\PanelSite\Features\Account\Registration\Http\Requests\ShowRegistrationRequest;
use Vevey\PanelSite\Shared\Support\AfterSignIn;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;
use Vevey\PanelSite\Shared\Support\NewPasswordRules;

/**
 * An account is always a new customer. An e-mail the shop already knows is refused, never joined to who gave it: nobody
 * proved here that the e-mail is theirs (ADR 7).
 */
final readonly class RegistrationController
{
    public function create(ShowRegistrationRequest $request, AfterSignIn $afterSignIn): Response|RedirectResponse
    {
        if (CurrentCustomer::get() instanceof Customer) {
            return to_route('site.orders.index');
        }

        return Inertia::render('registration/create', [
            'isBuying' => $afterSignIn->isCheckout(),
            'passwordHint' => NewPasswordRules::hint(),
        ]);
    }

    public function store(RegisterAccountRequest $request, RegisterCustomer $register, AfterSignIn $afterSignIn): RedirectResponse
    {
        try {
            $customer = $register->handle($request->toDto());
        } catch (CustomerAlreadyRegistered|ContactAlreadyInUse) {
            return back()->withErrors(['email' => __('panel-site::account.email_taken')]);
        }

        Auth::guard(CurrentCustomer::GUARD)->loginUsingId($customer->id, true);
        $request->session()->regenerate();

        return $afterSignIn->redirect();
    }
}
