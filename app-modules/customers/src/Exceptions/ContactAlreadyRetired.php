<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * A retired contact stays as history: it cannot be replaced or become primary again. Add it as a new contact instead.
 */
final class ContactAlreadyRetired extends DomainException
{
    public function __construct(public readonly string $identityId)
    {
        parent::__construct(sprintf('The contact %s is retired.', $identityId));
    }
}
