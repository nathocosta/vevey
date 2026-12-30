<?php

declare(strict_types=1);

namespace Vevey\Payments\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * Where one refund stands. A provider may take a while to give the money back, so a refund it accepted stays pending
 * until a query says it succeeded or failed. Only succeeded refunds count against the payment.
 */
enum PaymentRefundStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    public function isSucceeded(): bool
    {
        return $this === self::Succeeded;
    }

    public function isFailed(): bool
    {
        return $this === self::Failed;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Em andamento',
            self::Succeeded => 'Devolvido',
            self::Failed => 'Falhou',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Succeeded => 'success',
            self::Failed => 'danger',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'O provedor aceitou o pedido de estorno e ainda não concluiu',
            self::Succeeded => 'O dinheiro voltou para o cliente',
            self::Failed => 'O provedor não conseguiu devolver; nada foi descontado do pagamento',
        };
    }
}
