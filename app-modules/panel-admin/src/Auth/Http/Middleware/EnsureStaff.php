<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Auth\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Every page of the panel but the login: a signed in user with a role. Anyone else goes to the login, as a full visit
 * because it is another front-end entry.
 */
final readonly class EnsureStaff
{
    /**
     * @param  Closure(Request): SymfonyResponse  $next
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            if ($request->isMethodSafe()) {
                redirect()->setIntendedUrl($request->fullUrl());
            }

            return Inertia::location(route('admin.login'));
        }

        abort_unless($user->isStaff(), 403);

        return $next($request);
    }
}
