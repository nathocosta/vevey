<?php

declare(strict_types=1);

namespace Vevey\Orders\Events;

use Vevey\Shared\Contracts\OutboxEvent;

/**
 * An order was paid after its stock reservation expired (ADR 2): nothing left the stock, and the owner decides whether to
 * deliver or refund, or only refunds when the order was already cancelled. Announced once per order.
 */
final readonly class OrderPaidWithoutStock implements OutboxEvent
{
    public function __construct(public string $orderId) {}

    public static function outboxName(): string
    {
        return 'orders.order_paid_without_stock';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{order_id: string}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['order_id']);
    }

    /**
     * @return array{order_id: string}
     */
    public function toOutbox(): array
    {
        return ['order_id' => $this->orderId];
    }
}
