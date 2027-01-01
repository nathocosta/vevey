<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use Filament\Support\Colors\Color;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Arr;
use Vevey\Payments\Enums\PaymentStatus;

/**
 * The payment side of the order status (ADR 4), apart from fulfillment. Each charge has its own status in `payments`.
 */
enum OrderPaymentStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Expired = 'expired';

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

    public function isPartiallyRefunded(): bool
    {
        return $this === self::PartiallyRefunded;
    }

    public function isRefunded(): bool
    {
        return $this === self::Refunded;
    }

    public function isExpired(): bool
    {
        return $this === self::Expired;
    }

    /**
     * The shop has money of this order: paid, even if part of it went back.
     */
    public function holdsMoney(): bool
    {
        return $this->isPaid() || $this->isPartiallyRefunded();
    }

    /**
     * The status of an order whose charges stand like this, oldest first (ADR 4). The first rule that fits wins, so an
     * order paid twice with one charge refunded is still paid. A cancelled charge says nothing about the order: the
     * customer may have only changed the way to pay.
     *
     * @param  list<PaymentStatus>  $charges
     */
    public static function fromCharges(array $charges): self
    {
        $any = fn (PaymentStatus $status): bool => in_array($status, $charges, true);
        $closed = array_filter($charges, fn (PaymentStatus $charge): bool => ! $charge->isCancelled());

        return match (true) {
            $any(PaymentStatus::Paid) => self::Paid,
            $any(PaymentStatus::PartiallyRefunded) => self::PartiallyRefunded,
            $any(PaymentStatus::Refunded) => self::Refunded,
            $any(PaymentStatus::Pending), $closed === [] => self::Pending,
            Arr::last($closed)->isExpired() => self::Expired,
            default => self::Failed,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Paid => 'Pago',
            self::Failed => 'Recusado',
            self::PartiallyRefunded => 'Estornado em parte',
            self::Refunded => 'Estornado',
            self::Expired => 'Expirado',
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
            self::PartiallyRefunded => Color::Teal,
            self::Refunded => 'info',
            self::Expired => 'gray',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'Pedido criado, nenhum pagamento confirmado ainda',
            self::Paid => 'Pagamento confirmado pelo provedor ou no balcão',
            self::Failed => 'Pagamento recusado',
            self::PartiallyRefunded => 'Parte do valor foi devolvida ao cliente',
            self::Refunded => 'Todo o valor foi devolvido ao cliente; o pedido não aceita novo pagamento',
            self::Expired => 'Prazo de pagamento acabou sem pagamento',
        };
    }
}
