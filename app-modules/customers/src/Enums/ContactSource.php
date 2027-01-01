<?php

declare(strict_types=1);

namespace Vevey\Customers\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Where a customer contact came from (ADR 7).
 */
enum ContactSource: string implements HasDescription, HasLabel, HasTone
{
    case Web = 'web';
    case Pos = 'pos';
    case Whatsapp = 'whatsapp';
    case Instagram = 'instagram';
    case Import = 'import';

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

    public function isInstagram(): bool
    {
        return $this === self::Instagram;
    }

    public function isImport(): bool
    {
        return $this === self::Import;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Web => 'Site',
            self::Pos => 'Balcão',
            self::Whatsapp => 'WhatsApp',
            self::Instagram => 'Instagram',
            self::Import => 'Importação',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Web => Tone::Info,
            self::Pos => Tone::Warning,
            self::Whatsapp => Tone::Success,
            self::Instagram => Tone::Danger,
            self::Import => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Web => 'Informado pelo cliente na loja online',
            self::Pos => 'Registrado no atendimento presencial',
            self::Whatsapp => 'Recebido numa conversa de WhatsApp',
            self::Instagram => 'Recebido numa conversa do Instagram',
            self::Import => 'Trazido de uma importação de dados',
        };
    }
}
