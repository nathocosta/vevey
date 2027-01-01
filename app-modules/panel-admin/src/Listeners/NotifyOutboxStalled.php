<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Enums\Tone;
use App\Models\User;
use Vevey\PanelAdmin\Notifications\BellNotifier;
use Vevey\PanelAdmin\Notifications\PanelNotification;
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
        $notification = new PanelNotification(
            title: __('panel-admin::outbox.stalled.title'),
            body: __('panel-admin::outbox.stalled.body', [
                'pending' => $event->pending,
                'since' => $event->oldestOccurredAt->format('d/m/Y H:i'),
            ]),
            tone: Tone::Danger,
        );

        BellNotifier::sendToAllOrNone($notification, User::query()->role(Roles::Admin->value)->get(), 'outbox.stalled');
    }
}
