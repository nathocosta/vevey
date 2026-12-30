<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;
use Vevey\Customers\Enums\ContactType;

/**
 * An active contact belongs to one customer only (ADR 7): the other customer has to retire it first.
 */
final class ContactAlreadyInUse extends DomainException
{
    public function __construct(
        public readonly ContactType $type,
        public readonly string $value,
        public readonly string $ownerCustomerId,
    ) {
        parent::__construct(sprintf('The %s contact "%s" is already active for customer %s.', $type->value, $value, $ownerCustomerId));
    }
}
