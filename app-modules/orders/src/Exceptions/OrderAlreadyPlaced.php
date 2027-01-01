<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The id was already used by an order with other data (cart, buyer, address or payment method), so this is not the same
 * submit again. The screen starts a new order with a new id.
 */
final class OrderAlreadyPlaced extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("Order {$orderId} was already placed with other data.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
