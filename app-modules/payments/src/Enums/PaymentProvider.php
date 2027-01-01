<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Who processes the charge (decided 2026-12-20). `Manual` is the counter, with no provider to ask; `Fake` is the
 * development and test gateway, never bound in production. Each `integration-*` module adds its own case here.
 */
enum PaymentProvider: string implements HasDescription, HasLabel, HasTone
{
    case Manual = 'manual';
    case Fake = 'fake';

    public function isManual(): bool
    {
        return $this === self::Manual;
    }

    public function isFake(): bool
    {
        return $this === self::Fake;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'Balcão',
            self::Fake => 'Simulado',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Manual => Tone::Neutral,
            self::Fake => Tone::Warning,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Manual => 'Recebido na loja e confirmado pela atendente',
            self::Fake => 'Provedor de desenvolvimento, nunca usado em produção',
        };
    }
}
