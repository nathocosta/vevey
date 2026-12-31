<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use Vevey\Shared\Contracts\OutboxEvent;

/**
 * The provider declined the charge (a card, usually): the order may offer another try.
 */
final readonly class PaymentFailed implements OutboxEvent
{
    public function __construct(
        public string $paymentId,
        public string $orderId,
    ) {}

    public static function outboxName(): string
    {
        return 'payments.payment_failed';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{payment_id: string, order_id: string}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self($payload['payment_id'], $payload['order_id']);
    }

    /**
     * @return array{payment_id: string, order_id: string}
     */
    public function toOutbox(): array
    {
        return ['payment_id' => $this->paymentId, 'order_id' => $this->orderId];
    }
}
