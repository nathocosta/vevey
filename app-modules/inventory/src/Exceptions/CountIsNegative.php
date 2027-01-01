<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * Nobody counts fewer than zero units on a shelf.
 */
final class CountIsNegative extends DomainException
{
    public function __construct(public readonly string $productId)
    {
        parent::__construct("The count of product {$productId} cannot be negative.");
    }
}
