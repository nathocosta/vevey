<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Providers;

use App\Providers\AppServiceProvider;
use Illuminate\Support\ServiceProvider;
use Vevey\PanelSite\Shared\Http\RenderSiteErrors;

final class PanelSiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(RenderSiteErrors::class, AppServiceProvider::ERROR_PAGES);
    }
}
