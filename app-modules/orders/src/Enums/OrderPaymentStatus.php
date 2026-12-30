<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The payment side of the order status (ADR 4), apart from fulfillment. Each charge has its own status in `payments`.
 */
enum OrderPaymentStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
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

    public function isRefunded(): bool
    {
        return $this === self::Refunded;
    }

    public function isExpired(): bool
    {
        return $this === self::Expired;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando pagamento',
            self::Paid => 'Pago',
            self::Failed => 'Recusado',
            self::Refunded => 'Estornado',
            self::Expired => 'Expirado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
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
            self::Refunded => 'Valor devolvido ao cliente',
            self::Expired => 'Prazo de pagamento acabou e a reserva de estoque foi liberada',
        };
    }
}
