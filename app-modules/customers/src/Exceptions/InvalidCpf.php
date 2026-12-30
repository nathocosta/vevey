<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use InvalidArgumentException;

/**
 * A CPF that is not 11 digits or whose check digits do not match.
 */
final class InvalidCpf extends InvalidArgumentException
{
    public function __construct(public readonly string $value)
    {
        parent::__construct(sprintf('"%s" is not a valid CPF.', $value));
    }
}
