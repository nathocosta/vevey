<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Http;

use App\Enums\Tone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Route;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Throwable;
use Vevey\PanelSite\Shared\Data\StoreData;
use Vevey\PanelSite\Shared\Http\Middleware\HandleSiteInertiaRequests;
use Vevey\PanelSite\Shared\Queries\StoreQuery;

/**
 * What the customer sees when a page of the store fails. A write that fails keeps them on the screen with what they typed;
 * a page that cannot open shows an error page with the store around it, so there is a way out.
 */
final readonly class RenderSiteErrors
{
    private const array STATUSES = [403, 404, 419, 429, 500, 503];

    public function __construct(private StoreQuery $store) {}

    public function __invoke(ExceptionResponse $response): ExceptionResponse|RedirectResponse|null
    {
        $status = $response->statusCode();
        $request = $response->request;
        $route = $request->route();

        if (! $route instanceof Route || ! $route->named('site.*') || ! $request->hasSession()) {
            return null;
        }

        if (! in_array($status, self::STATUSES, true) || ($request->expectsJson() && ! $request->inertia())) {
            return null;
        }

        if (app()->hasDebugModeEnabled() && $status >= 500) {
            return null;
        }

        if (! $request->isMethodSafe()) {
            Inertia::flash('toast', [
                'tone' => Tone::Danger->value,
                'title' => __("panel-site::errors.{$status}.title"),
                'description' => __("panel-site::errors.{$status}.body"),
                'href' => null,
                'linkLabel' => null,
            ]);

            return back(303);
        }

        return $response
            ->render('errors/show', [
                'title' => __("panel-site::errors.{$status}.title"),
                'body' => __("panel-site::errors.{$status}.body"),
                'store' => $this->store(),
            ])
            ->usingMiddleware(HandleSiteInertiaRequests::class)
            ->withSharedData();
    }

    private function store(): StoreData
    {
        try {
            return $this->store->get();
        } catch (Throwable $throwable) {
            report($throwable);

            return $this->store->withoutMenu();
        }
    }
}
