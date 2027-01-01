<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Override;
use Vevey\PanelSite\Shared\Data\StoreData;
use Vevey\PanelSite\Shared\Queries\StoreQuery;

final class HandleSiteInertiaRequests extends Middleware
{
    protected $rootView = 'panel-site::app';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'store' => static fn (): StoreData => resolve(StoreQuery::class)->get(),
        ];
    }
}
