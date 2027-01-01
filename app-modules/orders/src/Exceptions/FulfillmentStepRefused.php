<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;
use Vevey\Orders\Enums\FulfillmentStatus;

/**
 * The order cannot take this step of separation and delivery now: it is not the next one, or the order is not paid, or it
 * was paid without its stock.
 */
final class FulfillmentStepRefused extends DomainException
{
    public function __construct(
        public readonly string $orderId,
        public readonly FulfillmentStatus $from,
        public readonly FulfillmentStatus $to,
    ) {
        parent::__construct("Order {$orderId} cannot go from {$from->value} to {$to->value}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId, 'from' => $this->from->value, 'to' => $this->to->value];
    }
}
