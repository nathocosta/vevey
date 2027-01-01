<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use DomainException;

/**
 * Nothing in the catalog is free: the price and the promotional price are above zero.
 */
final class PriceIsNotPositive extends DomainException
{
    /**
     * @param  'price'|'promo_price'  $field
     */
    public function __construct(public readonly string $field)
    {
        parent::__construct("The {$field} must be above zero.");
    }
}
