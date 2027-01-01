<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * Stock enters, leaves and is reserved in whole units above zero; the reason of the movement gives the direction.
 */
final class StockQuantityIsNotPositive extends DomainException
{
    public function __construct(public readonly string $productId)
    {
        parent::__construct("The quantity of product {$productId} must be positive.");
    }
}
