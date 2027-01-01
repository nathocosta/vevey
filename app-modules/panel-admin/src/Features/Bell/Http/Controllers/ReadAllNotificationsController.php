<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Vevey\PanelAdmin\Features\Bell\Http\Requests\ReadAllNotificationsRequest;

final readonly class ReadAllNotificationsController
{
    public function __invoke(ReadAllNotificationsRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
