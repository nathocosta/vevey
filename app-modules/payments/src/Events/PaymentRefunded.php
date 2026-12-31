<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Vevey\Shared\Contracts\OutboxEvent;

/**
 * A refund of a payment concluded: `amount` went back now, `totalRefunded` so far, and whether that is all of it.
 */
final readonly class PaymentRefunded implements OutboxEvent
{
    public function __construct(
        public string $paymentId,
        public string $orderId,
        public string $refundId,
        public Money $amount,
        public Money $totalRefunded,
        public bool $isFullyRefunded,
    ) {}

    public static function outboxName(): string
    {
        return 'payments.payment_refunded';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{payment_id: string, order_id: string, refund_id: string, amount_cents: int, total_refunded_cents: int, is_fully_refunded: bool}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self(
            paymentId: $payload['payment_id'],
            orderId: $payload['order_id'],
            refundId: $payload['refund_id'],
            amount: Money::ofMinor($payload['amount_cents'], MoneyCast::CURRENCY),
            totalRefunded: Money::ofMinor($payload['total_refunded_cents'], MoneyCast::CURRENCY),
            isFullyRefunded: $payload['is_fully_refunded'],
        );
    }

    /**
     * @return array{payment_id: string, order_id: string, refund_id: string, amount_cents: int, total_refunded_cents: int, is_fully_refunded: bool}
     */
    public function toOutbox(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'order_id' => $this->orderId,
            'refund_id' => $this->refundId,
            'amount_cents' => $this->amount->getMinorAmount()->toInt(),
            'total_refunded_cents' => $this->totalRefunded->getMinorAmount()->toInt(),
            'is_fully_refunded' => $this->isFullyRefunded,
        ];
    }
}
