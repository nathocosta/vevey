<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\PanelAdmin\Notifications\StockAlert;

/**
 * The balance crossed the product's reorder point. Tells the stock staff in the panel bell.
 */
final class NotifyStockBelowReorderPoint
{
    public function handle(StockBelowReorderPoint $event): void
    {
        StockAlert::send($event->productId, 'below_reorder_point', 'warning', ['on_hand' => $event->onHand, 'reorder_point' => $event->reorderPoint]);
    }
}
