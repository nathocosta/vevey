<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Shared\Support\AfterSignIn;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

/**
 * Sends who is not signed in to do it, and keeps where they were going. The contract makes it run before the models of the
 * route are found, so a visitor gets the same answer for an order that exists and for one that does not.
 */
final readonly class RequireCustomer implements AuthenticatesRequests
{
    public function __construct(private AfterSignIn $afterSignIn) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (CurrentCustomer::get() instanceof Customer) {
            return $next($request);
        }

        $this->afterSignIn->returnTo($request);

        // 303 also turns a form sent with PUT or DELETE into a plain visit.
        return to_route('site.login.create', status: Response::HTTP_SEE_OTHER);
    }
}
