<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The same order was submitted again after its time to pay ended (or after it was cancelled): its stock may no longer be held, so no charge is opened.
 */
final class PaymentWindowClosed extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("The time to pay order {$orderId} is over.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['order_id' => $this->orderId];
    }
}
