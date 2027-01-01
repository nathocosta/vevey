<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Auth\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Vevey\PanelAdmin\Auth\Http\Requests\LoginRequest;
use Vevey\PanelAdmin\Auth\Http\Requests\LogoutRequest;
use Vevey\PanelAdmin\Auth\Http\Requests\ShowLoginRequest;
use Vevey\Permissions\Console\Commands\SyncPermissions\SyncPermissionsCommand;

final readonly class LoginController
{
    public function create(ShowLoginRequest $request): Response|RedirectResponse
    {
        if ($request->user() instanceof User) {
            return to_route('admin.home');
        }

        return Inertia::render('auth/login', [
            'filled' => app()->isLocal()
                ? ['email' => SyncPermissionsCommand::SUPER_ADMIN_EMAIL, 'password' => 'password']
                : ['email' => '', 'password' => ''],
        ]);
    }

    public function store(LoginRequest $request): SymfonyResponse
    {
        $request->authenticate();

        return Inertia::location(redirect()->intended(route('admin.home'))->getTargetUrl());
    }

    public function destroy(LogoutRequest $request): SymfonyResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(route('admin.login'));
    }
}
