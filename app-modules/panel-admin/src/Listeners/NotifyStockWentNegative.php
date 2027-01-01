<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Enums\Tone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\PanelAdmin\Notifications\StockAlert;
use Vevey\Shared\Support\CurrentOutboxMessage;

/**
 * The balance crossed zero; only a counter sale is meant to do that. Tells the stock staff in the panel bell.
 * Queued, because it arrives through the outbox, and safe to run twice for the same message (ADR 10).
 */
final class NotifyStockWentNegative implements ShouldQueue
{
    public int $tries = 5;

    /**
     * Seconds until each retry. The outbox already counts the message as delivered, so the queue has to insist.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600];

    public function handle(StockWentNegative $event): void
    {
        StockAlert::send($event->productId, 'negative', Tone::Danger, ['on_hand' => $event->onHand], CurrentOutboxMessage::id());
    }
}
