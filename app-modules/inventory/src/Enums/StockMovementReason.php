<?php

declare(strict_types=1);

namespace Vevey\Inventory\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * Why a ledger line exists (ADR 2). Each reason fixes the sign of the quantity; on Postgres a CHECK repeats the rule.
 */
enum StockMovementReason: string implements HasDescription, HasLabel, HasTone
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Return = 'return';
    case Adjustment = 'adjustment';

    public function isPurchase(): bool
    {
        return $this === self::Purchase;
    }

    public function isSale(): bool
    {
        return $this === self::Sale;
    }

    public function isReturn(): bool
    {
        return $this === self::Return;
    }

    public function isAdjustment(): bool
    {
        return $this === self::Adjustment;
    }

    /**
     * Purchases and returns only bring stock in, sales only take it out, adjustments go either way. Never zero.
     */
    public function acceptsQuantity(int $quantity): bool
    {
        return match ($this) {
            self::Purchase, self::Return => $quantity > 0,
            self::Sale => $quantity < 0,
            self::Adjustment => $quantity !== 0,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Purchase => 'Entrada',
            self::Sale => 'Venda',
            self::Return => 'Devolução',
            self::Adjustment => 'Ajuste',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Purchase => Tone::Success,
            self::Sale => Tone::Info,
            self::Return => Tone::Warning,
            self::Adjustment => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Purchase => 'Mercadoria que chegou (nota de fornecedor ou produção da cozinha)',
            self::Sale => 'Saída por pedido pago ou venda no balcão',
            self::Return => 'Produto devolvido que volta para a prateleira',
            self::Adjustment => 'Diferença encontrada numa contagem (quebra, erro, sobra)',
        };
    }
}
