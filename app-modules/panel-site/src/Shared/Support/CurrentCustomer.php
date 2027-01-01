<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Vevey\Customers\Models\Customer;

/**
 * The customer signed in to the store, or null for a visitor. The default guard is the staff's, so `$request->user()` is
 * never the customer (ADR 7).
 */
final class CurrentCustomer
{
    public const string GUARD = 'customers';

    public static function get(): ?Customer
    {
        $customer = Auth::guard(self::GUARD)->user();

        return $customer instanceof Customer ? $customer : null;
    }

    /**
     * For the pages behind `RequireCustomer`.
     */
    public static function getOrFail(): Customer
    {
        return self::get() ?? throw new AuthenticationException(guards: [self::GUARD]);
    }
}
