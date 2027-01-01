<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Providers;

use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Vevey\PanelSite\Shared\Http\RenderSiteErrors;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final class PanelSiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(RenderSiteErrors::class, AppServiceProvider::ERROR_PAGES);
    }

    /**
     * Counted by customer: many of them may share an address, and `throttle:10,10` only knows the staff's guard.
     */
    public function boot(): void
    {
        foreach (['site-checkout', 'site-password'] as $name) {
            RateLimiter::for($name, static fn (): Limit => Limit::perMinutes(10, 10)->by(CurrentCustomer::getOrFail()->id));
        }

        // By e-mail too, known or not, so no one fills the inbox of someone else.
        RateLimiter::for('site-password-link', static function (Request $request): array {
            // Not validated yet: it may be a list.
            $email = $request->input('email');

            return [
                Limit::perMinutes(10, 10)->by('ip:' . $request->ip()),
                Limit::perMinutes(10, 3)->by('email:' . (is_string($email) ? Str::lower(mb_trim($email)) : '')),
            ];
        });
    }
}
