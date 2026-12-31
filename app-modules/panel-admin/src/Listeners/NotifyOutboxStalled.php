<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Models\User;
use Filament\Notifications\Notification;
use Vevey\PanelAdmin\Notifications\BellNotifier;
use Vevey\Permissions\Enums\Roles;
use Vevey\Shared\Events\OutboxStalled;

/**
 * Domain events are stuck, so an order may be paid and still look unpaid. Tells the owner in the panel bell. The bell is
 * written here and not queued, because a stopped queue may be the very reason.
 */
final class NotifyOutboxStalled
{
    public function handle(OutboxStalled $event): void
    {
        $recipients = User::query()->role(Roles::Admin->value)->get();

        $notification = Notification::make()
            ->title(__('panel-admin::outbox.stalled.title'))
            ->body(__('panel-admin::outbox.stalled.body', [
                'pending' => $event->pending,
                'since' => $event->oldestOccurredAt->format('d/m/Y H:i'),
            ]))
            ->danger();

        BellNotifier::sendNow($notification, $recipients);
    }
}
