<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Vevey\Customers\DTOs\ChangePasswordData;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\WrongPassword;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Support\PasswordTokens;

/**
 * A customer changes their own store password, proving they know the current one. The "remember me" of every device stops
 * working, so the caller signs the current one in again, and so does a link to set the password sent before.
 */
final readonly class ChangePassword
{
    public function __construct(private PasswordTokens $tokens) {}

    /**
     * @throws WrongPassword|CustomerIsDeleted
     */
    public function handle(ChangePasswordData $data): void
    {
        DB::transaction(function () use ($data): void {
            $customer = Customer::lockForChange($data->customerId);

            throw_if($customer->password === null || ! Hash::check($data->currentPassword, $customer->password), WrongPassword::class, $customer->id);

            $customer->password = $data->newPassword;
            $customer->setRememberToken(Str::random(60));
            $customer->save();

            $this->tokens->delete($customer);
        });
    }
}
