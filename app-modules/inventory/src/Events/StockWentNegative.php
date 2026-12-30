<?php

declare(strict_types=1);

namespace Vevey\Inventory\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A counter sale took the on hand balance below zero (ADR 5): a receipt or a count is missing. Announced once, when
 * it crosses zero.
 */
final readonly class StockWentNegative implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $productId,
        public int $onHand,
    ) {}
}
