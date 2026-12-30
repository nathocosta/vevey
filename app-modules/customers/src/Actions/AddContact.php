<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\AddContactData;
use Vevey\Customers\DTOs\ContactData;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Models\Customer;

/**
 * Adds a contact to a customer, e.g. a second WhatsApp number. It becomes primary when asked or when it is the first
 * active contact of its type.
 */
final class AddContact
{
    /**
     * @throws ContactAlreadyInUse|InvalidContact|CustomerIsDeleted
     */
    public function handle(AddContactData $data): ContactData
    {
        return DB::transaction(function () use ($data): ContactData {
            $customer = Customer::lockForChange($data->customerId);

            return ContactData::fromModel($customer->addContact($data->type, $data->value, $data->source, $data->makePrimary));
        });
    }
}
