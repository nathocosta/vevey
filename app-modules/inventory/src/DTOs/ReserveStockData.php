<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

use Carbon\CarbonImmutable;

/**
 * Stock to hold for a site or WhatsApp order until it is paid or `expiresAt` passes.
 */
final readonly class ReserveStockData
{
    /**
     * @param  list<StockItemData>  $items
     */
    public function __construct(
        public string $orderId,
        public array $items,
        public CarbonImmutable $expiresAt,
    ) {}
}
