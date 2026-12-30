<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * Takes a contact out of use without deleting it (ADR 7). When it was the primary one, the most recent active contact
 * of the same type takes its place. Retiring a retired contact changes nothing.
 */
final class RetireContact
{
    /**
     * @throws CustomerIsDeleted
     */
    public function handle(string $identityId): void
    {
        DB::transaction(function () use ($identityId): void {
            $identity = CustomerIdentity::query()->findOrFail($identityId);
            $customer = Customer::lockForChange($identity->customer_id);
            $identity->refresh();

            if ($identity->isRetired()) {
                return;
            }

            $wasPrimary = $identity->is_primary;
            $identity->retire();

            if ($wasPrimary) {
                $customer->identities()->active()->where('type', $identity->type)->latest()->orderByDesc('id')->first()?->update(['is_primary' => true]);
            }
        });
    }
}
