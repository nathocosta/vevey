<?php

declare(strict_types=1);

namespace Vevey\Inventory\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The reconciliation found a cached on hand that no longer matches the ledger. Nothing is
 * corrected: `php artisan stock:rebuild` does that on purpose.
 */
final readonly class StockLevelDiverged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $productId,
        public int $cachedOnHand,
        public int $ledgerOnHand,
    ) {}
}
