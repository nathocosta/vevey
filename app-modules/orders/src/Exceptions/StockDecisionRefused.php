<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * There is nothing to decide about the stock of this order: it was not paid, was refunded, or its stock already left.
 */
final class StockDecisionRefused extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("Order {$orderId} is not waiting for a stock decision.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
