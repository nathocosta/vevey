<?php

declare(strict_types=1);

namespace Vevey\Payments\Events;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Shared\Contracts\OutboxEvent;

/**
 * The money of a charge came in: the provider said so when asked, or the counter received it. Also announced for a
 * charge that had expired or been cancelled when the provider says it was paid after all (decided 2026-12-20), so a
 * listener must be idempotent and must not assume the order is still waiting.
 */
final readonly class PaymentConfirmed implements OutboxEvent
{
    public function __construct(
        public string $paymentId,
        public string $orderId,
        public Money $amount,
        public PaymentMethod $method,
        public CarbonImmutable $paidAt,
    ) {}

    public static function outboxName(): string
    {
        return 'payments.payment_confirmed';
    }

    public static function outboxVersion(): int
    {
        return 1;
    }

    /**
     * @param  array{payment_id: string, order_id: string, amount_cents: int, method: string, paid_at: string}  $payload
     */
    public static function fromOutbox(array $payload, int $version): static
    {
        return new self(
            paymentId: $payload['payment_id'],
            orderId: $payload['order_id'],
            amount: Money::ofMinor($payload['amount_cents'], MoneyCast::CURRENCY),
            method: PaymentMethod::from($payload['method']),
            paidAt: CarbonImmutable::parse($payload['paid_at'])->setTimezone(config('app.timezone')),
        );
    }

    /**
     * @return array{payment_id: string, order_id: string, amount_cents: int, method: string, paid_at: string}
     */
    public function toOutbox(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'order_id' => $this->orderId,
            'amount_cents' => $this->amount->getMinorAmount()->toInt(),
            'method' => $this->method->value,
            'paid_at' => $this->paidAt->toIso8601String(),
        ];
    }
}
