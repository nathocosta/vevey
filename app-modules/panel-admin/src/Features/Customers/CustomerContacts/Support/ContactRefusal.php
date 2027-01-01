<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Support;

use DomainException;
use InvalidArgumentException;
use Vevey\Customers\Exceptions\ContactAlreadyRetired;
use Vevey\Customers\Models\Customer;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CustomerRefusal;

final class ContactRefusal
{
    /**
     * @return array<string, string>
     */
    public static function errors(DomainException|InvalidArgumentException $refusal, Customer $customer): array
    {
        return ['value' => self::message($refusal, $customer)];
    }

    public static function message(DomainException|InvalidArgumentException $refusal, Customer $customer): string
    {
        return $refusal instanceof ContactAlreadyRetired
            ? __('panel-admin::customers.errors.contact_retired')
            : implode(' ', CustomerRefusal::errors($refusal, customerId: $customer->id));
    }
}
