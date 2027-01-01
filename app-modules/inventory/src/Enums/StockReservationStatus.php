<?php

declare(strict_types=1);

namespace Vevey\Inventory\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Life of a reservation (ADR 2): active until the payment (fulfilled) or the cancellation or expiry (released).
 */
enum StockReservationStatus: string implements HasDescription, HasLabel, HasTone
{
    case Active = 'active';
    case Fulfilled = 'fulfilled';
    case Released = 'released';

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function isFulfilled(): bool
    {
        return $this === self::Fulfilled;
    }

    public function isReleased(): bool
    {
        return $this === self::Released;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Reservado',
            self::Fulfilled => 'Vendido',
            self::Released => 'Liberado',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Active => Tone::Warning,
            self::Fulfilled => Tone::Success,
            self::Released => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Active => 'Segura o estoque até o pagamento ou a expiração',
            self::Fulfilled => 'Pagamento confirmado: virou venda no ledger',
            self::Released => 'Pedido cancelado ou reserva expirada: o estoque voltou a ficar disponível',
        };
    }
}
