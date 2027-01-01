<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\PanelAdmin\Notifications\BellNotifier;
use Vevey\Permissions\Enums\Roles;
use Vevey\Shared\Support\CurrentOutboxMessage;

/**
 * An order was paid after its reservation expired. Tells the owner, who opens it and delivers or refunds (ADR 2). Queued,
 * because it arrives through the outbox, and safe to run twice for the same message (ADR 10).
 */
final class NotifyOrderPaidWithoutStock implements ShouldQueue
{
    public int $tries = 5;

    /**
     * Seconds until each retry. The outbox already counts the message as delivered, so the queue has to insist.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600];

    public function handle(OrderPaidWithoutStock $event): void
    {
        $order = Order::query()->findOrFail($event->orderId);
        $recipients = User::query()->role(Roles::Admin->value)->get();

        $notification = Notification::make()
            ->title(__('panel-admin::orders.alerts.paid_without_stock.title', ['number' => $order->number]))
            ->body(__('panel-admin::orders.alerts.paid_without_stock.' . ($order->isPaidAfterCancelled() ? 'body_cancelled' : 'body')))
            ->danger()
            ->actions([
                Action::make('order')
                    ->label(__('panel-admin::orders.see_order'))
                    ->url(OrderResource::getUrl('view', ['record' => $order->id], panel: 'admin'))
                    ->markAsRead(),
            ]);

        BellNotifier::send($notification, $recipients, 'orders.paid_without_stock', CurrentOutboxMessage::id());
    }
}
