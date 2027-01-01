<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Vevey\PanelAdmin\Features\Bell\Http\Requests\ReadNotificationRequest;

final readonly class ReadNotificationController
{
    public function __invoke(ReadNotificationRequest $request, DatabaseNotification $notification): RedirectResponse
    {
        $notification->markAsRead();

        return back();
    }
}
