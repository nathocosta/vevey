<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Support;

use DomainException;
use InvalidArgumentException;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidAddress;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;

/**
 * What the customers module refused, said to the person on the field they can fix.
 */
final class CustomerRefusal
{
    /**
     * @param  string|null  $email  the login email typed, which is also an email contact: a problem with it belongs on its field
     * @return array<string, string>
     */
    public static function errors(DomainException|InvalidArgumentException $refusal, ?string $email = null, ?string $customerId = null, string $contactField = 'contacts'): array
    {
        return match (true) {
            $refusal instanceof CustomerAlreadyRegistered => [$refusal->field => self::alreadyRegistered($refusal)],
            $refusal instanceof InvalidCpf => ['cpf' => __('panel-admin::customers.errors.invalid_cpf')],
            $refusal instanceof CustomerIsDeleted => ['name' => self::deleted()],
            $refusal instanceof ContactAlreadyInUse => [self::contactField($refusal->type, $refusal->value, $email, $contactField) => self::contactInUse($refusal, $customerId)],
            $refusal instanceof InvalidContact => [self::contactField($refusal->type, $refusal->value, $email, $contactField) => self::invalidContact($refusal->type)],
            $refusal instanceof InvalidAddress => [$refusal->field => __("panel-admin::customers.errors.invalid_{$refusal->field}")],
            default => throw $refusal,
        };
    }

    public static function deleted(): string
    {
        return __('panel-admin::customers.errors.customer_deleted');
    }

    public static function invalidContact(ContactType $type): string
    {
        return __('panel-admin::customers.errors.invalid_contact', ['type' => mb_strtolower($type->getLabel())]);
    }

    /**
     * The message for a contact already active elsewhere: on this very customer, on a deleted customer (who must be
     * restored before the contact can be retired there) or on another customer.
     */
    private static function contactInUse(ContactAlreadyInUse $refusal, ?string $customerId): string
    {
        if ($refusal->ownerCustomerId === $customerId) {
            return __('panel-admin::customers.errors.contact_own', ['value' => $refusal->value]);
        }

        $owner = Customer::withTrashed()->find($refusal->ownerCustomerId);

        return __('panel-admin::customers.errors.' . ($owner?->trashed() === true ? 'contact_in_use_deleted' : 'contact_in_use'), [
            'value' => $refusal->value,
            'name' => $owner->name ?? '—',
        ]);
    }

    private static function alreadyRegistered(CustomerAlreadyRegistered $refusal): string
    {
        return __('panel-admin::customers.errors.' . ($refusal->existingIsDeleted ? 'already_registered_deleted' : "{$refusal->field}_taken"));
    }

    private static function contactField(ContactType $type, string $value, ?string $email, string $default): string
    {
        $isLogin = $type->isEmail() && $email !== null && mb_strtolower(mb_trim($email)) === mb_strtolower(mb_trim($value));

        return $isLogin ? 'email' : $default;
    }
}
