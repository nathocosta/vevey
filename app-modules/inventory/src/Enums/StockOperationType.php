<?php

declare(strict_types=1);

namespace Vevey\Inventory\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * What a stock operation posted from the panel was. A receipt only writes purchases; a count only writes adjustments,
 * and a count where everything matched writes none, so the type is what tells the operation apart.
 */
enum StockOperationType: string implements HasColor, HasDescription, HasLabel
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

    public function getColor(): string
    {
        return match ($this) {
            self::Receipt => 'success',
            self::Count => 'info',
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
