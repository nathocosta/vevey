<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Customers\Actions\SetPassword;
use Vevey\Customers\Exceptions\PasswordLinkExpired;
use Vevey\Customers\Support\PasswordTokens;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests\SetPasswordRequest;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests\ShowNewPasswordRequest;
use Vevey\PanelSite\Shared\Support\AfterSignIn;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;
use Vevey\PanelSite\Shared\Support\NewPasswordRules;

final readonly class NewPasswordController
{
    use FlashesToast;

    public function create(ShowNewPasswordRequest $request, string $token, PasswordTokens $tokens): Response
    {
        return Inertia::render('new-password/create', [
            'token' => $token,
            'email' => $request->email(),
            'isValid' => $tokens->isValid($request->email(), $token),
            'passwordHint' => NewPasswordRules::hint(),
        ]);
    }

    public function store(SetPasswordRequest $request, string $token, SetPassword $setPassword, AfterSignIn $afterSignIn): RedirectResponse
    {
        $data = $request->toDto($token);

        try {
            $customerId = $setPassword->handle($data);
        } catch (PasswordLinkExpired) {
            // The page checks the link again and offers another one.
            return to_route('site.new-password.create', ['token' => $token, 'email' => $data->email]);
        }

        Auth::guard(CurrentCustomer::GUARD)->loginUsingId($customerId, true);
        $request->session()->regenerate();
        $this->toast(__('panel-site::account.password_set'));

        return $afterSignIn->redirect();
    }
}
