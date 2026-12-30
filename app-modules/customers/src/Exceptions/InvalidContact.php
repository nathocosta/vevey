<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use InvalidArgumentException;
use Vevey\Customers\Enums\ContactType;

/**
 * A contact value that cannot be normalized into its type (a phone without area code, a malformed email...).
 */
final class InvalidContact extends InvalidArgumentException
{
    public function __construct(public readonly ContactType $type, public readonly string $value)
    {
        parent::__construct(sprintf('"%s" is not a valid %s contact.', $value, $type->value));
    }
}
