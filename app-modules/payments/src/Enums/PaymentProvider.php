<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Who processes the charge (decided 2026-12-20). `Manual` is the counter, with no provider to ask; `Fake` is the
 * development and test gateway, never bound in production. Each `integration-*` module adds its own case here.
 */
enum PaymentProvider: string implements HasColor, HasDescription, HasLabel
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

    public function getColor(): string
    {
        return match ($this) {
            self::Manual => 'gray',
            self::Fake => 'warning',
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
