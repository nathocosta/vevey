<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests\SendPasswordLinkRequest;
use Vevey\PanelSite\Features\Account\PasswordLink\Http\Requests\ShowPasswordLinkRequest;
use Vevey\PanelSite\Features\Account\PasswordLink\Jobs\SendPasswordLinkJob;

/**
 * Asks for the link that sets the password. The answer is the same for every email: the store does not tell who it knows.
 */
final readonly class PasswordLinkController
{
    private const string SENT = 'site.password_link_sent';

    public function create(ShowPasswordLinkRequest $request): Response
    {
        return Inertia::render('password-link/create', ['isSent' => $request->session()->has(self::SENT)]);
    }

    public function store(SendPasswordLinkRequest $request): RedirectResponse
    {
        dispatch(new SendPasswordLinkJob($request->email()));

        return to_route('site.password-link.create')->with(self::SENT, true);
    }
}
