<?php

declare(strict_types=1);

namespace Vevey\Customers\Support;

use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use LogicException;
use SensitiveParameter;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * The tokens of the links that set a store password (ADR 7): one per email, kept hashed, good for one use and for the time in
 * `auth.passwords.customers.expire`.
 */
final readonly class PasswordTokens
{
    /**
     * Who the email belongs to: the customer who signs in with it or, when they have no login email yet, who has it as an
     * active contact. That one gets the email filled in, not saved: it becomes the login once the link proves it is theirs.
     */
    public function customerOf(string $email): ?Customer
    {
        try {
            $email = ContactNormalizer::email($email);
        } catch (InvalidContact) {
            return null;
        }

        $customer = Customer::withTrashed()->where('email', $email)->first();

        if ($customer instanceof Customer) {
            return $customer->trashed() ? null : $customer;
        }

        $customer = CustomerIdentity::query()->active()->where('type', ContactType::Email)->where('value', $email)->first()?->customer;

        if (! $customer instanceof Customer || $customer->trashed() || $customer->email !== null) {
            return null;
        }

        $customer->email = $email;

        return $customer;
    }

    public function isValid(string $email, #[SensitiveParameter] string $token): bool
    {
        $customer = $this->customerOf($email);

        return $customer instanceof Customer && $this->broker()->tokenExists($customer, $token);
    }

    /**
     * The link sent before this one stops working.
     */
    public function create(Customer $customer): string
    {
        return $this->broker()->createToken($customer);
    }

    public function delete(Customer $customer): void
    {
        $this->broker()->deleteToken($customer);
    }

    private function broker(): PasswordBroker
    {
        $broker = Password::broker('customers');

        return $broker instanceof PasswordBroker ? $broker : throw new LogicException('The customers password broker must be the one of Laravel.');
    }
}
