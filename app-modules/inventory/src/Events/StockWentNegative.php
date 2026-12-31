<?php

declare(strict_types=1);

namespace Vevey\Inventory\Events;

use Vevey\Shared\Contracts\OutboxEvent;

/**
 * A counter sale took the on hand balance below zero (ADR 5): a receipt or a count is missing. Announced once, when
 * it crosses zero.
 */
final readonly class StockWentNegative implements OutboxEvent
{
    public function __construct(
        public string $productId,
        public int $onHand,
    ) {}

    public static function outboxName(): string
    {
        return 'inventory.stock_went_negative';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{product_id: string, on_hand: int}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['product_id'], $payload['on_hand']);
    }

    /**
     * @return array{product_id: string, on_hand: int}
     */
    public function toOutbox(): array
    {
        return ['product_id' => $this->productId, 'on_hand' => $this->onHand];
    }
}
