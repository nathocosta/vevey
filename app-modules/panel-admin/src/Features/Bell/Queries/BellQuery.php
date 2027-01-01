<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Queries;

use App\Models\User;
use Vevey\PanelAdmin\Features\Bell\Data\BellData;
use Vevey\PanelAdmin\Features\Bell\Data\BellNotificationData;

final readonly class BellQuery
{
    private const int LATEST = 20;

    public function for(User $user): BellData
    {
        return new BellData(
            unread: $user->unreadNotifications()->count(),
            latest: array_values($user->notifications()->limit(self::LATEST)->get()->map(BellNotificationData::fromModel(...))->all()),
        );
    }
}
