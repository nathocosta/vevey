<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Login\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final class CustomerLoginRequest extends FormRequest
{
    private const int MAX_ATTEMPTS = 5;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
        ];
    }

    /**
     * E-mails are kept in lower case (ADR 7). A customer without a password, met on WhatsApp, gets the same answer as a
     * wrong one: the store does not tell who it knows.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $email = Str::lower($this->safe()->string('email')->trim()->toString());
        $key = 'site-login:' . Str::transliterate($email) . '|' . $this->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', [
                'seconds' => $seconds = RateLimiter::availableIn($key),
                'minutes' => (int) ceil($seconds / 60),
            ])]);
        }

        $password = $this->safe()->string('password')->toString();

        if (! Auth::guard(CurrentCustomer::GUARD)->attempt(['email' => $email, 'password' => $password], true)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $this->session()->regenerate();
    }
}
