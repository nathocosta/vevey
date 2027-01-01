<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * A slug goes in the address of the page: letters, numbers, dashes and underscores, with no spaces.
 */
final class SlugIsInvalid extends DomainException
{
    public function __construct(public readonly string $slug)
    {
        parent::__construct("\"{$slug}\" is not a valid slug.");
    }
}
