<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Vevey\Customers\Models\Customer;

/**
 * Sends the customer to the trash. Never for good: orders point to customers, and the contacts are kept as history.
 */
final class DeleteCustomer
{
    public function handle(string $customerId): void
    {
        Customer::query()->findOrFail($customerId)->delete();
    }
}
