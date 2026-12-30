<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * The order already holds stock for another cart. Repeating the same reservation is a retry and changes nothing;
 * a different one would leave the new lines unreserved, so the caller releases the order first and reserves again.
 */
final class OrderAlreadyReserved extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("Order {$orderId} already holds a different stock reservation; release it before reserving again.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
