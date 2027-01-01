<?php

declare(strict_types=1);

namespace Vevey\Inventory\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * What a stock operation posted from the panel was. A receipt only writes purchases; a count only writes adjustments,
 * and a count where everything matched writes none, so the type is what tells the operation apart.
 */
enum StockOperationType: string implements HasDescription, HasLabel, HasTone
{
    case Receipt = 'receipt';
    case Count = 'count';

    public function isReceipt(): bool
    {
        return $this === self::Receipt;
    }

    public function isCount(): bool
    {
        return $this === self::Count;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Receipt => 'Entrada',
            self::Count => 'Contagem',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Receipt => Tone::Success,
            self::Count => Tone::Info,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Receipt => 'Chegou mercadoria: a quantidade digitada entra no estoque',
            self::Count => 'Prateleira contada: o sistema grava a diferença para o saldo',
        };
    }
}
