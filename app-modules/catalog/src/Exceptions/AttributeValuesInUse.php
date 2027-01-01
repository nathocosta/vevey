<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * Products use these values of the attribute, so neither the values nor the attribute can go: the products would lose
 * them silently.
 */
final class AttributeValuesInUse extends DomainException
{
    /**
     * @param  array<string, int>  $productsByValue  how many products use each value
     */
    public function __construct(public readonly string $attribute, public readonly array $productsByValue)
    {
        parent::__construct(sprintf('Products use these values of "%s": %s.', $attribute, implode(', ', array_keys($productsByValue))));
    }
}
