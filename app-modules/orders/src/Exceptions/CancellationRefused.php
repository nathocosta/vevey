<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The order was already paid, perhaps a moment ago: cancelling it means giving money back, which is not done here.
 */
final class CancellationRefused extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("Order {$orderId} is paid and cannot be cancelled by the buyer.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
