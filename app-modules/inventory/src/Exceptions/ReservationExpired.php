<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * A payment arrived after the order's reservation expired. The inventory changes nothing: the caller keeps
 * the order paid and tells the owner, who delivers or refunds (ADR 2, decided 2026-12-31).
 */
final class ReservationExpired extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("The stock reservation of order {$orderId} expired before it was fulfilled.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
