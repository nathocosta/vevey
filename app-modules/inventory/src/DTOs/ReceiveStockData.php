<?php

declare(strict_types=1);

namespace Vevey\Inventory\DTOs;

/**
 * A receipt (invoice or kitchen production). `operationId` is generated when the form opens, so the same submit
 * twice is recorded once.
 */
final readonly class ReceiveStockData
{
    /**
     * @param  list<StockItemData>  $items
     */
    public function __construct(
        public string $operationId,
        public ?string $userId,
        public array $items,
        public ?string $document = null,
        public ?string $note = null,
    ) {}
}
