<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Auth\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class LoginRequest extends FormRequest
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
            'remember' => ['boolean'],
        ];
    }

    /**
     * Someone without a role gets the same answer as a wrong password: the panel does not tell who has an account.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $key = Str::transliterate(Str::lower($this->safe()->string('email')->toString()) . '|' . $this->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', [
                'seconds' => $seconds = RateLimiter::availableIn($key),
                'minutes' => (int) ceil($seconds / 60),
            ])]);
        }

        $isStaff = Auth::guard('web')->attemptWhen(
            $this->safe()->only(['email', 'password']),
            static fn (User $user): bool => $user->isStaff(),
            $this->safe()->boolean('remember'),
        );

        if (! $isStaff) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($key);
        $this->session()->regenerate();
    }
}
