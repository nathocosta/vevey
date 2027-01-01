<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Customers\DTOs\SetPasswordData;
use Vevey\Customers\Exceptions\PasswordLinkExpired;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\PasswordTokens;

/**
 * Sets the store password of who received the link by email, which proves the email is theirs. Opens the account of a customer
 * the staff registered, and replaces a forgotten password. The link works once, and the "remember me" of every device stops.
 */
final readonly class SetPassword
{
    public function __construct(private PasswordTokens $tokens) {}

    /**
     * @return string the customer's id
     *
     * @throws PasswordLinkExpired
     */
    public function handle(SetPasswordData $data): string
    {
        return DB::transaction(function () use ($data): string {
            $id = $this->tokens->customerOf($data->email)?->id;

            // Read again with the row locked, so the same link opened twice sets one password.
            Customer::query()->whereKey($id)->lockForUpdate()->first();
            $customer = $this->tokens->customerOf($data->email);

            throw_if(! $customer instanceof Customer || $customer->id !== $id || ! $this->tokens->isValid($data->email, $data->token), PasswordLinkExpired::class);

            $customer->password = $data->password;
            $customer->email_verified_at ??= now();
            $customer->setRememberToken(Str::random(60));
            $customer->save();

            $this->tokens->delete($customer);

            return $customer->id;
        });
    }
}
