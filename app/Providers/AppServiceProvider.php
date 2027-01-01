<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

class AppServiceProvider extends ServiceProvider
{
    /**
     * The tag of the callables that turn an error into a page, one per panel. Each answers null for what is not its own.
     */
    public const string ERROR_PAGES = 'panels.error-pages';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Every model registers a morph alias (modules in their own ServiceProvider); sync:permissions builds the permissions from this map.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'users' => User::class,
            'media' => Media::class,
        ]);

        // Inertia takes a single handler for the whole application.
        Inertia::handleExceptionsUsing(static function (ExceptionResponse $response): mixed {
            foreach (app()->tagged(self::ERROR_PAGES) as $render) {
                $page = $render($response);

                if ($page !== null) {
                    return $page;
                }
            }

            return null;
        });
    }
}
