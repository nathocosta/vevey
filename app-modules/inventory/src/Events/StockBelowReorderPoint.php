<?php

declare(strict_types=1);

namespace Vevey\Inventory\Events;

use Vevey\Shared\Contracts\OutboxEvent;

/**
 * A movement took the on hand balance below the product's reorder point. Announced once, when it crosses.
 */
final readonly class StockBelowReorderPoint implements OutboxEvent
{
    public function __construct(
        public string $productId,
        public int $onHand,
        public int $reorderPoint,
    ) {}

    public static function outboxName(): string
    {
        return 'inventory.stock_below_reorder_point';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{product_id: string, on_hand: int, reorder_point: int}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['product_id'], $payload['on_hand'], $payload['reorder_point']);
    }

    /**
     * @return array{product_id: string, on_hand: int, reorder_point: int}
     */
    public function toOutbox(): array
    {
        return ['product_id' => $this->productId, 'on_hand' => $this->onHand, 'reorder_point' => $this->reorderPoint];
    }
}
