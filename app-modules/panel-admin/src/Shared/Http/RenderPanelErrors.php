<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Shared\Http;

use App\Enums\Tone;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Vevey\PanelAdmin\Shared\Http\Middleware\HandleAdminInertiaRequests;

/**
 * What the staff sees when a page of the panel fails. A write that fails keeps the person on the screen with what they
 * typed, and says why; a page that cannot open shows an error page inside the panel.
 */
final readonly class RenderPanelErrors
{
    private const array STATUSES = [403, 404, 419, 429, 500, 503];

    public function __invoke(ExceptionResponse $response): ExceptionResponse|RedirectResponse|null
    {
        $status = $response->statusCode();
        $request = $response->request;

        if (! $request->is('admin', 'admin/*') || ! in_array($status, self::STATUSES, true) || ($request->expectsJson() && ! $request->inertia())) {
            return null;
        }

        if (app()->hasDebugModeEnabled() && $status >= 500) {
            return null;
        }

        if (! $request->isMethodSafe()) {
            Inertia::flash('toast', [
                'tone' => Tone::Danger->value,
                'title' => __("panel-admin::errors.{$status}.title"),
                'description' => __("panel-admin::errors.{$status}.body"),
                'href' => null,
                'linkLabel' => null,
            ]);

            return back(303);
        }

        return $response
            ->render($request->user() instanceof User ? 'errors/show' : 'auth/error', [
                'status' => $status,
                'title' => __("panel-admin::errors.{$status}.title"),
                'body' => __("panel-admin::errors.{$status}.body"),
            ])
            ->usingMiddleware(HandleAdminInertiaRequests::class)
            ->withSharedData();
    }
}
