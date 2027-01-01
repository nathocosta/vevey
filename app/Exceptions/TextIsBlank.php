<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/**
 * A text the record cannot exist without came empty or with only spaces.
 */
final class TextIsBlank extends DomainException
{
    public function __construct(public readonly string $field)
    {
        parent::__construct("The {$field} cannot be blank.");
    }
}
