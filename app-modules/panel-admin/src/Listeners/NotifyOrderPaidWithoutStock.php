<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Notifications\OrderAlert;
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

        OrderAlert::send($order, 'paid_without_stock', CurrentOutboxMessage::id(), $order->isPaidAfterCancelled() ? 'body_cancelled' : 'body');
    }
}
