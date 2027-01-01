<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The site sells only to who is signed in, so every site order belongs to a customer (ADR 4, decided 2027-01-01). The counter
 * and WhatsApp still sell to anyone.
 */
final class CustomerAccountRequired extends DomainException
{
    public function __construct(public readonly string $orderId)
    {
        parent::__construct("The site order {$orderId} has no customer: who buys on the site must be signed in.");
    }
}
