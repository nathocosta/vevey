<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * A payment arrived after the order's reservation expired. What to do then is deferred in the ADR (2026-11-09), so
 * the inventory changes nothing and leaves the decision to the caller.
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
