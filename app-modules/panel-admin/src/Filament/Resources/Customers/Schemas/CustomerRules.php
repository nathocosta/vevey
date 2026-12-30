<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\Customers\Schemas;

use Closure;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerAlreadyRegistered;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * Form validation built on the customers module's normalizer, so the panel accepts exactly what the actions accept,
 * and the messages for the module's domain exceptions.
 */
final class CustomerRules
{
    /**
     * A valid CPF. Whether another customer has it is decided by the customers module's actions, which raise
     * CustomerAlreadyRegistered (see alreadyRegisteredMessage).
     *
     * @return Closure(string, mixed, Closure(string): void): void
     */
    public static function cpf(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                return;
            }

            try {
                ContactNormalizer::cpf((string) $value);
            } catch (InvalidCpf) {
                $fail(__('panel-admin::customers.errors.invalid_cpf'));
            }
        };
    }

    /**
     * A value that normalizes into the contact type the closure resolves.
     *
     * @param  Closure(): mixed  $type
     * @return Closure(string, mixed, Closure(string): void): void
     */
    public static function contact(Closure $type): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($type): void {
            $contactType = $type();
            $contactType = is_string($contactType) ? ContactType::tryFrom($contactType) : $contactType;

            if (! $contactType instanceof ContactType || blank($value)) {
                return;
            }

            try {
                $contactType->normalize((string) $value);
            } catch (InvalidContact) {
                $fail(self::invalidContactMessage($contactType));
            }
        };
    }

    public static function invalidContactMessage(ContactType $type): string
    {
        return __('panel-admin::customers.errors.invalid_contact', ['type' => mb_strtolower($type->getLabel())]);
    }

    public static function alreadyRegisteredMessage(CustomerAlreadyRegistered $exception): string
    {
        if ($exception->existingIsDeleted) {
            return __('panel-admin::customers.errors.already_registered_deleted');
        }

        return __("panel-admin::customers.errors.{$exception->field}_taken");
    }

    /**
     * The message for a contact already active elsewhere: on this very customer, on a deleted customer (who must be
     * restored before the contact can be retired there) or on another customer.
     */
    public static function contactInUseMessage(ContactAlreadyInUse $exception, ?string $currentCustomerId = null): string
    {
        if ($exception->ownerCustomerId === $currentCustomerId) {
            return __('panel-admin::customers.errors.contact_own', ['value' => $exception->value]);
        }

        $owner = Customer::withTrashed()->find($exception->ownerCustomerId);

        return __($owner?->trashed() ? 'panel-admin::customers.errors.contact_in_use_deleted' : 'panel-admin::customers.errors.contact_in_use', [
            'value' => $exception->value,
            'name' => $owner->name ?? '—',
        ]);
    }
}
