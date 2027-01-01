<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Vevey\Customers\Models\Customer;

final class RestoreCustomer
{
    public function handle(string $customerId): void
    {
        Customer::onlyTrashed()->findOrFail($customerId)->restore();
    }
}
