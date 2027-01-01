<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where the customer goes after signing in or creating an account: the page that asked for it, or else the cart when there
 * is something in it, or else their orders. Laravel's own "intended" address is left to the staff login of the same browser.
 */
final readonly class AfterSignIn
{
    private const string KEY = 'site.after_sign_in';

    public function __construct(private Session $session, private Cart $cart) {}

    /**
     * Every address of a customer that receives a form also shows a page, so going back to it always works.
     */
    public function returnTo(Request $request): void
    {
        $this->session->put(self::KEY, $request->getRequestUri());
    }

    public function isCheckout(): bool
    {
        return $this->session->get(self::KEY) === route('site.checkout.create', absolute: false);
    }

    public function redirect(): RedirectResponse
    {
        $address = $this->session->pull(self::KEY);

        return match (true) {
            is_string($address) => redirect()->to($address),
            $this->cart->count() > 0 => to_route('site.cart.show'),
            default => to_route('site.orders.index'),
        };
    }

    public function forget(): void
    {
        $this->session->forget(self::KEY);
    }
}
