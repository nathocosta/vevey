<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * The password given is not the customer's, or they have none yet.
 */
final class WrongPassword extends DomainException
{
    public function __construct(public readonly string $customerId)
    {
        parent::__construct("The current password of customer {$customerId} does not match.");
    }
}
