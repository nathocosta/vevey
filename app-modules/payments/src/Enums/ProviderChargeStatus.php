<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The life of a charge as a provider reports it, translated by each gateway adapter. Refunds come apart, as a list,
 * so the payment's refund status is always computed here and never trusted from the adapter.
 */
enum ProviderChargeStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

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

    /**
     * The payment status this answer leads to, before refunds.
     */
    public function toPaymentStatus(): PaymentStatus
    {
        return match ($this) {
            self::Pending => PaymentStatus::Pending,
            self::Paid => PaymentStatus::Paid,
            self::Failed => PaymentStatus::Failed,
            self::Expired => PaymentStatus::Expired,
            self::Cancelled => PaymentStatus::Cancelled,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Aberta no provedor',
            self::Paid => 'Paga no provedor',
            self::Failed => 'Recusada no provedor',
            self::Expired => 'Expirada no provedor',
            self::Cancelled => 'Cancelada no provedor',
        };
    }

    /**
     * @return string|array<int, string>
     */
    public function getColor(): string|array
    {
        return $this->toPaymentStatus()->getColor();
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'O provedor ainda espera o pagamento',
            self::Paid => 'O provedor recebeu o pagamento',
            self::Failed => 'O provedor recusou o pagamento',
            self::Expired => 'O prazo da cobrança acabou no provedor',
            self::Cancelled => 'A cobrança foi cancelada no provedor',
        };
    }
}
