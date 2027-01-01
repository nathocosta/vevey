<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\Orders\OrderResource;
use Vevey\PanelAdmin\Notifications\BellNotifier;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Permissions\Enums\Roles;

/**
 * Two charges of the same order were paid before the second could be cancelled (ADR 1). Tells the owner, who refunds one of
 * them: nothing is refunded by itself. Queued, because it arrives through the outbox, and told once per order.
 */
final class NotifyOrderPaidTwice implements ShouldQueue
{
    public int $tries = 5;

    /**
     * Seconds until each retry. The outbox already counts the message as delivered, so the queue has to insist.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600];

    public function handle(PaymentConfirmed $event): void
    {
        $order = Order::query()->find($event->orderId);

        if (! $order instanceof Order || ! OrderResource::isPaidTwice($order)) {
            return;
        }

        $notification = Notification::make()
            ->title(__('panel-admin::orders.alerts.paid_twice.title', ['number' => $order->number]))
            ->body(__('panel-admin::orders.alerts.paid_twice.body'))
            ->danger()
            ->actions([
                Action::make('order')
                    ->label(__('panel-admin::orders.see_order'))
                    ->url(OrderResource::getUrl('view', ['record' => $order->id], panel: 'admin'))
                    ->markAsRead(),
            ]);

        BellNotifier::send($notification, User::query()->role(Roles::Admin->value)->get(), 'orders.paid_twice', $order->id);
    }
}
