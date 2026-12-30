<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a charge stands. It moves only along canMoveTo(), and only from what the provider answers to a query.
 * Failed, expired and cancelled charges may still turn paid when the provider says so (decided 2026-12-20): the money
 * came in.
 */
enum PaymentStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    public function isPaid(): bool
    {
        return $this === self::Paid;
    }

    public function isFailed(): bool
    {
        return $this === self::Failed;
    }

    public function isExpired(): bool
    {
        return $this === self::Expired;
    }

    public function isCancelled(): bool
    {
        return $this === self::Cancelled;
    }

    public function isPartiallyRefunded(): bool
    {
        return $this === self::PartiallyRefunded;
    }

    public function isRefunded(): bool
    {
        return $this === self::Refunded;
    }

    /**
     * The money came in: paid, whether or not part of it went back since.
     */
    public function wasPaid(): bool
    {
        return in_array($this, [self::Paid, self::PartiallyRefunded, self::Refunded], true);
    }

    /**
     * Whether there is still money that can be given back.
     */
    public function isRefundable(): bool
    {
        return $this->isPaid() || $this->isPartiallyRefunded();
    }

    /**
     * Whether a provider answer that the charge was paid may be recorded: from pending, and also from failed, expired or
     * cancelled, because the provider is the truth (a declined card tried again on the same charge, a Pix paid in the
     * last second).
     */
    public function canBecomePaid(): bool
    {
        return in_array($this, [self::Pending, self::Failed, self::Expired, self::Cancelled], true);
    }

    public function canMoveTo(self $status): bool
    {
        return match ($status) {
            self::Paid => $this->canBecomePaid(),
            self::Failed, self::Expired, self::Cancelled => $this->isPending(),
            self::PartiallyRefunded => $this->isRefundable(),
            self::Refunded => $this->isRefundable(),
            self::Pending => false,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Paid => 'Pago',
            self::Failed => 'Recusado',
            self::Expired => 'Expirado',
            self::Cancelled => 'Cancelado',
            self::PartiallyRefunded => 'Estornado em parte',
            self::Refunded => 'Estornado',
        };
    }

    /**
     * @return string|array<int, string>
     */
    public function getColor(): string|array
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Expired => 'gray',
            self::Cancelled => Color::Purple,
            self::PartiallyRefunded => Color::Teal,
            self::Refunded => 'info',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'Cobrança aberta no provedor, ainda sem pagamento',
            self::Paid => 'O provedor confirmou o pagamento, ou a atendente recebeu no balcão',
            self::Failed => 'O provedor recusou o pagamento',
            self::Expired => 'O prazo acabou sem pagamento',
            self::Cancelled => 'A loja cancelou a cobrança antes do prazo',
            self::PartiallyRefunded => 'Parte do valor foi devolvida ao cliente',
            self::Refunded => 'Todo o valor foi devolvido ao cliente',
        };
    }
}
