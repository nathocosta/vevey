<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Notifications;

use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

/**
 * Puts a notification in the panel bell. With a key, the row's id comes from the key, the kind of notification and
 * the person, so a listener that runs again (the outbox delivers at least once, ADR 10) finds it there and does not tell
 * them twice, while two kinds from the same event are both told.
 */
final class BellNotifier
{
    /**
     * @param  Collection<int, User>  $recipients
     */
    public static function send(Notification $notification, Collection $recipients, string $kind, ?string $onceKey = null): void
    {
        if ($onceKey === null) {
            $notification->sendToDatabase($recipients);

            return;
        }

        foreach ($recipients as $user) {
            $message = $notification->toDatabase();
            $message->id = Uuid::uuid5($onceKey, "{$kind}:{$user->id}")->toString();

            if (! $user->notifications()->whereKey($message->id)->exists()) {
                $user->notifyNow($message);
            }
        }
    }

    /**
     * Writes the bell at once, without the queue: for everyone or, if one fails, for no one, so it can be tried again.
     *
     * @param  Collection<int, User>  $recipients
     */
    public static function sendNow(Notification $notification, Collection $recipients): void
    {
        DB::transaction(static function () use ($notification, $recipients): void {
            foreach ($recipients as $user) {
                $user->notifyNow($notification->toDatabase());
            }
        });
    }
}
