<?php

declare(strict_types=1);

namespace Vevey\Catalog\Exceptions;

use Brick\Money\Money;
use DomainException;

/**
 * A promotional price only makes sense below the regular one.
 */
final class PromoPriceIsNotLower extends DomainException
{
    public function __construct(public readonly Money $price, public readonly Money $promoPrice)
    {
        parent::__construct("The promotional price {$promoPrice} is not below the price {$price}.");
    }
}
