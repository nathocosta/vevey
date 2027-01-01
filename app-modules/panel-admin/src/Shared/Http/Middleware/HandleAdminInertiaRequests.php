<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Shared\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Override;
use Vevey\PanelAdmin\Features\Bell\Data\BellData;
use Vevey\PanelAdmin\Features\Bell\Queries\BellQuery;
use Vevey\PanelAdmin\Navigation\AdminNavigation;
use Vevey\PanelAdmin\Shared\Data\PanelUserData;

final class HandleAdminInertiaRequests extends Middleware
{
    protected $rootView = 'panel-admin::app';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'user' => $user instanceof User ? PanelUserData::fromModel($user) : null,
            'navigation' => fn (): array => $user instanceof User ? resolve(AdminNavigation::class)->for($user, $request) : [],
            'bell' => fn (): ?BellData => $user instanceof User ? resolve(BellQuery::class)->for($user) : null,
        ];
    }
}
