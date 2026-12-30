<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * A deleted customer is read-only: their contacts, addresses and data change only after the customer is restored.
 */
final class CustomerIsDeleted extends DomainException
{
    public function __construct(public readonly string $customerId)
    {
        parent::__construct(sprintf('The customer %s is deleted: restore it before changing it.', $customerId));
    }
}
