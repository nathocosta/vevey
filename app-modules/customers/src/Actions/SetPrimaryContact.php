<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\Exceptions\ContactAlreadyRetired;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * Makes a contact the primary one of its type; the previous primary stays active.
 */
final class SetPrimaryContact
{
    /**
     * @throws ContactAlreadyRetired|CustomerIsDeleted
     */
    public function handle(string $identityId): void
    {
        DB::transaction(function () use ($identityId): void {
            $identity = CustomerIdentity::query()->findOrFail($identityId);
            $customer = Customer::lockForChange($identity->customer_id);
            $identity->refresh();

            throw_if($identity->isRetired(), ContactAlreadyRetired::class, $identity->id);

            if ($identity->is_primary) {
                return;
            }

            $customer->identities()->active()->where('type', $identity->type)->where('is_primary', true)->update(['is_primary' => false]);
            $identity->update(['is_primary' => true]);
        });
    }
}
