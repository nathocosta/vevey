<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

/**
 * Deletes a saved address for good (orders keep their own snapshot). When it was the default, the most recent
 * remaining address becomes the default.
 */
final class DeleteAddress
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

            $address->delete();

            if ($address->is_default) {
                $customer->addresses()->latest()->orderByDesc('id')->first()?->update(['is_default' => true]);
            }
        });
    }
}
