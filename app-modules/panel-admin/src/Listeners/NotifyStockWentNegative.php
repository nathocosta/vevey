<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use Vevey\Inventory\Events\StockWentNegative;
use Vevey\PanelAdmin\Notifications\StockAlert;

/**
 * The balance crossed zero; only a counter sale is meant to do that. Tells the stock staff in the panel bell.
 */
final class NotifyStockWentNegative
{
    public function handle(StockWentNegative $event): void
    {
        StockAlert::send($event->productId, 'negative', 'danger', ['on_hand' => $event->onHand]);
    }
}
