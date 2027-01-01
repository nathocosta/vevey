<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

/**
 * Signs the customer out of every device where they entered with a password that is no longer theirs. Laravel's
 * AuthenticateSession looks at the default guard, the staff's, and empties the whole session, where a staff login of the
 * same browser may be. The contract makes it run before RequireCustomer, which then sees a visitor.
 */
final readonly class EndSessionsOfOldPassword implements AuthenticatesRequests
{
    private const string KEY = 'site.password_hash';

    public function __construct(private Cart $cart) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $known = $request->session()->get(self::KEY);
        $current = $this->hash();

        if (is_string($known) && $current !== null && ! hash_equals($current, $known)) {
            $this->guard()->logoutCurrentDevice();
            $this->cart->clear();
        }

        $response = $next($request);

        // Read again: this request may have signed someone in or out, or changed the password.
        $hash = $this->hash();
        $hash === null ? $request->session()->forget(self::KEY) : $request->session()->put(self::KEY, $hash);

        return $response;
    }

    private function hash(): ?string
    {
        $customer = CurrentCustomer::get();

        return $customer instanceof Customer ? $this->guard()->hashPasswordForCookie($customer->getAuthPassword()) : null;
    }

    private function guard(): SessionGuard
    {
        return Auth::guard(CurrentCustomer::GUARD);
    }
}
