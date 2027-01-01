<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * How the customer pays (decided 2026-12-20). Online the site charges Pix and credit card through the provider; debit
 * card and cash exist only at the counter, where every method is a manual payment (card means the card machine). No boleto: it settles in days and a stock
 * reservation lasts minutes.
 */
enum PaymentMethod: string implements HasDescription, HasLabel, HasTone
{
    case Pix = 'pix';
    case CreditCard = 'credit_card';
    case DebitCard = 'debit_card';
    case Cash = 'cash';

    public function isPix(): bool
    {
        return $this === self::Pix;
    }

    public function isCreditCard(): bool
    {
        return $this === self::CreditCard;
    }

    public function isDebitCard(): bool
    {
        return $this === self::DebitCard;
    }

    public function isCash(): bool
    {
        return $this === self::Cash;
    }

    /**
     * Whether a provider can charge it online: Pix and credit card. Debit card and cash only exist at the counter.
     */
    public function canBeChargedByProvider(): bool
    {
        return $this->isPix() || $this->isCreditCard();
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pix => 'Pix',
            self::CreditCard => 'Cartão de crédito',
            self::DebitCard => 'Cartão de débito',
            self::Cash => 'Dinheiro',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Pix => Tone::Success,
            self::CreditCard => Tone::Info,
            self::DebitCard => Tone::Primary,
            self::Cash => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pix => 'QR Code ou copia-e-cola, confirmado em segundos',
            self::CreditCard => 'No site pelo provedor; no balcão pela maquininha',
            self::DebitCard => 'No balcão pela maquininha',
            self::Cash => 'Só no balcão',
        };
    }
}
