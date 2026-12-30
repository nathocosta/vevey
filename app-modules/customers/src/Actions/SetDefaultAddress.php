<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

/**
 * Makes an address the customer's default one.
 */
final class SetDefaultAddress
{
    /**
     * @throws CustomerIsDeleted
     */
    public function handle(string $addressId): void
    {
        DB::transaction(function () use ($addressId): void {
            $address = CustomerAddress::query()->findOrFail($addressId);
            $customer = Customer::lockForChange($address->customer_id);
            $address->refresh();

            if ($address->is_default) {
                return;
            }

            $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }
}
