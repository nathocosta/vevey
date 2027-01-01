<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * The separation and delivery side of the order status (ADR 4), apart from payment. It only walks forward, one step at a
 * time, along next(). Cancelling is not one of those steps: today only an order never paid is cancelled (CancelUnpaidOrder),
 * and from which statuses a person may cancel is still open (issue #12).
 */
enum FulfillmentStatus: string implements HasColor, HasDescription, HasLabel
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function isPending(): bool
    {
        return $this === self::Pending;
    }

    public function isPreparing(): bool
    {
        return $this === self::Preparing;
    }

    public function isReady(): bool
    {
        return $this === self::Ready;
    }

    public function isShipped(): bool
    {
        return $this === self::Shipped;
    }

    public function isDelivered(): bool
    {
        return $this === self::Delivered;
    }

    public function isCancelled(): bool
    {
        return $this === self::Cancelled;
    }

    /**
     * The step after this one, or null at the end. An order picked up at the shop goes from ready to delivered.
     */
    public function next(DeliveryMethod $deliveryMethod): ?self
    {
        return match ($this) {
            self::Pending => self::Preparing,
            self::Preparing => self::Ready,
            self::Ready => $deliveryMethod->isPickup() ? self::Delivered : self::Shipped,
            self::Shipped => self::Delivered,
            self::Delivered, self::Cancelled => null,
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Aguardando separação',
            self::Preparing => 'Em separação',
            self::Ready => 'Pronto',
            self::Shipped => 'Enviado',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Preparing => 'warning',
            self::Ready => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Pending => 'Ainda não começou a ser separado',
            self::Preparing => 'Itens sendo separados e embalados',
            self::Ready => 'Pronto para retirada na loja ou para envio',
            self::Shipped => 'Saiu para entrega',
            self::Delivered => 'Entregue ao cliente ou retirado na loja',
            self::Cancelled => 'Pedido cancelado',
        };
    }
}
