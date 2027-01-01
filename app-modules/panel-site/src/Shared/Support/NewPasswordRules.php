<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Closure;
use Illuminate\Validation\Rules\Password;
use Vevey\Customers\Models\Customer;

/**
 * What a password must be when it is chosen: in the registration, in the change and in the link sent by e-mail.
 */
final class NewPasswordRules
{
    /**
     * @return list<mixed>
     */
    public static function all(): array
    {
        return ['required', 'string', Password::min(Customer::PASSWORD_MIN_LENGTH), self::fits(...)];
    }

    /**
     * What the screens say under the field.
     */
    public static function hint(): string
    {
        return __('panel-site::account.password_hint', ['min' => Customer::PASSWORD_MIN_LENGTH]);
    }

    /**
     * In bytes, which `max` does not count: a letter with an accent takes two.
     */
    private static function fits(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > Customer::PASSWORD_MAX_BYTES) {
            $fail(__('panel-site::account.password_too_long', ['max' => Customer::PASSWORD_MAX_BYTES]));
        }
    }
}
