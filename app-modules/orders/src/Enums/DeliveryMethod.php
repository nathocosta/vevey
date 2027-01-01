<?php

declare(strict_types=1);

namespace Vevey\Orders\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

/**
 * How the order reaches the customer (ADR 4). A pickup order has no shipping address.
 */
enum DeliveryMethod: string implements HasDescription, HasLabel, HasTone
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function isDelivery(): bool
    {
        return $this === self::Delivery;
    }

    public function isPickup(): bool
    {
        return $this === self::Pickup;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Delivery => 'Entrega',
            self::Pickup => 'Retirada na loja',
        };
    }

    public function getTone(): Tone
    {
        return match ($this) {
            self::Delivery => Tone::Info,
            self::Pickup => Tone::Neutral,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Delivery => 'Enviado para o endereço do pedido',
            self::Pickup => 'Cliente retira na loja, sem endereço nem frete',
        };
    }
}
