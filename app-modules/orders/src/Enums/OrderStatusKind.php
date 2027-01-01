<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Which of the two statuses of an order a line of its history is about (ADR 4).
 */
enum OrderStatusKind: string implements HasDescription, HasLabel, HasTone
{
    case Payment = 'payment';
    case Fulfillment = 'fulfillment';

    public function isPayment(): bool
    {
        return $this === self::Payment;
    }

    public function isFulfillment(): bool
    {
        return $this === self::Fulfillment;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Payment => 'Pagamento',
            self::Fulfillment => 'Separação e entrega',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Payment => Tone::Success,
            self::Fulfillment => Tone::Info,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Payment => 'Mudança no status de pagamento do pedido',
            self::Fulfillment => 'Mudança no status de separação e entrega do pedido',
        };
    }
}
