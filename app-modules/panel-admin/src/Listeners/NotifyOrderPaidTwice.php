<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Support\PaidTwice;
use Vevey\PanelAdmin\Notifications\OrderAlert;
use Vevey\Payments\Events\PaymentConfirmed;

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

        if ($order instanceof Order && PaidTwice::isTrueFor($order)) {
            OrderAlert::send($order, 'paid_twice', $order->id);
        }
    }
}
