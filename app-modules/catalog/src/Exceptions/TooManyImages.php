<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * A product shows a limited number of images.
 */
final class TooManyImages extends DomainException
{
    public function __construct(public readonly int $max)
    {
        parent::__construct("A product has at most {$max} images.");
    }
}
