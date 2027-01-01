<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Vevey\Customers\DTOs\PasswordTokenData;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\PasswordTokens;

/**
 * Prepares the link that lets the owner of an email set the store password, the first one or a new one. Null when the email
 * is of no customer, or of a deleted one: who asked is not told.
 */
final readonly class CreatePasswordToken
{
    public function __construct(private PasswordTokens $tokens) {}

    public function handle(string $email): ?PasswordTokenData
    {
        $customer = $this->tokens->customerOf($email);

        if (! $customer instanceof Customer) {
            return null;
        }

        return new PasswordTokenData($customer->getEmailForPasswordReset(), $customer->hasAccount(), $this->tokens->create($customer));
    }
}
