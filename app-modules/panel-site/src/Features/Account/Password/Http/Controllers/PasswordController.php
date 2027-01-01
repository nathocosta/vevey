<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Password\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\Customers\Actions\ChangePassword;
use Vevey\Customers\Exceptions\WrongPassword;
use Vevey\PanelSite\Features\Account\Password\Http\Requests\ChangePasswordRequest;
use Vevey\PanelSite\Features\Account\Password\Http\Requests\ShowPasswordRequest;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;
use Vevey\PanelSite\Shared\Support\NewPasswordRules;

final readonly class PasswordController
{
    use FlashesToast;

    public function edit(ShowPasswordRequest $request): Response
    {
        return Inertia::render('password/edit', ['passwordHint' => NewPasswordRules::hint()]);
    }

    public function update(ChangePasswordRequest $request, ChangePassword $change): RedirectResponse
    {
        $data = $request->toDto();

        try {
            $change->handle($data);
        } catch (WrongPassword) {
            return back()->withErrors(['current_password' => __('panel-site::account.wrong_password')]);
        }

        // The change ended the "remember me" of every device; this one goes on.
        Auth::guard(CurrentCustomer::GUARD)->loginUsingId($data->customerId, true);
        $this->toast(__('panel-site::account.password_changed'));

        return to_route('site.profile.edit');
    }
}
