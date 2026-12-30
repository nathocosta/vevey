<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\ContactData;
use Vevey\Customers\DTOs\ReplaceContactData;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\ContactAlreadyRetired;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * A contact changed (the customer got a new number): retires the old identity and adds the new value with the same
 * type, taking over its primary flag (ADR 7). Orders keep pointing at the customer, so no history is lost. The same
 * value typed in another format changes nothing.
 */
final class ReplaceContact
{
    /**
     * @throws ContactAlreadyRetired|ContactAlreadyInUse|InvalidContact|CustomerIsDeleted
     */
    public function handle(ReplaceContactData $data): ContactData
    {
        return DB::transaction(function () use ($data): ContactData {
            $identity = CustomerIdentity::query()->findOrFail($data->identityId);
            $customer = Customer::lockForChange($identity->customer_id);
            $identity->refresh();

            throw_if($identity->isRetired(), ContactAlreadyRetired::class, $identity->id);

            if ($identity->type->normalize($data->value) === $identity->value) {
                return ContactData::fromModel($identity);
            }

            $wasPrimary = $identity->is_primary;
            $identity->retire();

            return ContactData::fromModel($customer->addContact($identity->type, $data->value, $data->source, $wasPrimary));
        });
    }
}
