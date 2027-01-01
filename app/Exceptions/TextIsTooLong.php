<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * A text longer than its column takes.
 */
final class TextIsTooLong extends DomainException
{
    public function __construct(public readonly string $field, public readonly int $max)
    {
        parent::__construct("The {$field} is longer than {$max} characters.");
    }
}
