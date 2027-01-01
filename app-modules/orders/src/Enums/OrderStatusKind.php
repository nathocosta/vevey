<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Which of the two statuses of an order a line of its history is about (ADR 4).
 */
enum OrderStatusKind: string implements HasColor, HasDescription, HasLabel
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

    public function getColor(): string
    {
        return match ($this) {
            self::Payment => 'success',
            self::Fulfillment => 'info',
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
