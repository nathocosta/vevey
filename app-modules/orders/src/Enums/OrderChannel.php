<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Where the order was placed (ADR 5). Set on creation and never changed; every channel goes through the same service.
 */
enum OrderChannel: string implements HasColor, HasDescription, HasLabel
{
    case Web = 'web';
    case Pos = 'pos';
    case Whatsapp = 'whatsapp';

    public function isWeb(): bool
    {
        return $this === self::Web;
    }

    public function isPos(): bool
    {
        return $this === self::Pos;
    }

    public function isWhatsapp(): bool
    {
        return $this === self::Whatsapp;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Web => 'Site',
            self::Pos => 'Balcão',
            self::Whatsapp => 'WhatsApp',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Web => 'info',
            self::Pos => 'warning',
            self::Whatsapp => 'success',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Web => 'Pedido feito pelo cliente na loja online',
            self::Pos => 'Venda presencial registrada no PDV',
            self::Whatsapp => 'Pedido montado pela atendente a partir de uma conversa',
        };
    }
}
