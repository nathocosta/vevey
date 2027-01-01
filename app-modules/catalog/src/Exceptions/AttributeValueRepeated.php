<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * Two values of the same attribute with the same slug could not be told apart in the filters of the store.
 */
final class AttributeValueRepeated extends DomainException
{
    public function __construct(public readonly string $slug)
    {
        parent::__construct("The attribute has more than one value with the slug \"{$slug}\".");
    }
}
