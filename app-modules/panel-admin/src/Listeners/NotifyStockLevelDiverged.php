<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Listeners;

use App\Enums\Tone;
use Vevey\Inventory\Events\StockLevelDiverged;
use Vevey\PanelAdmin\Notifications\StockAlert;

/**
 * The daily reconciliation found a balance that disagrees with the ledger; announced every day until someone runs
 * stock:rebuild. Tells the stock staff in the panel bell.
 */
final class NotifyStockLevelDiverged
{
    public function handle(StockLevelDiverged $event): void
    {
        StockAlert::send($event->productId, 'diverged', Tone::Danger, ['cached' => $event->cachedOnHand, 'ledger' => $event->ledgerOnHand]);
    }
}
