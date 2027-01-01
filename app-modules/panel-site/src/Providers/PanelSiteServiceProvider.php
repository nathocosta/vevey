<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Providers;

use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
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
    }
}
