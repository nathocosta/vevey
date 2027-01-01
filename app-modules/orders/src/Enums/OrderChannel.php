<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Where the order was placed (ADR 5). Set on creation and never changed; every channel goes through the same service.
 */
enum OrderChannel: string implements HasDescription, HasLabel, HasTone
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

    public function getTone(): Tone
    {
        return match ($this) {
            self::Web => Tone::Info,
            self::Pos => Tone::Warning,
            self::Whatsapp => Tone::Success,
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
