<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;

/**
 * A charge was asked for an order that was already paid, even if refunded since: nothing is opened, so the customer
 * cannot pay twice.
 */
final class OrderAlreadyPaid extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("Order {$orderId} is already paid.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
