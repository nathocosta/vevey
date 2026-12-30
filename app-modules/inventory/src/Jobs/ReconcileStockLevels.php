<?php

declare(strict_types=1);

namespace Vevey\Inventory\Jobs;

use Illuminate\Support\Facades\Log;
use Vevey\Inventory\Events\StockLevelDiverged;
use Vevey\Inventory\Support\StockLevelDrift;

/**
 * Daily check that every cached on hand still matches the ledger. A divergence is logged
 * and announced, never corrected: fixing it is a deliberate `php artisan stock:rebuild` once the cause is known.
 */
final class ReconcileStockLevels
{
    public function __construct(private readonly StockLevelDrift $drift) {}

    public function handle(): void
    {
        foreach ($this->drift->find() as $balance) {
            Log::warning('Stock level diverged', $balance);

            event(new StockLevelDiverged($balance['product_id'], $balance['on_hand'], $balance['ledger_on_hand']));
        }
    }
}
