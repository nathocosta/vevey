<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * Two counts of the same product in one operation disagree about what is on the shelf.
 */
final class ProductCountedTwice extends DomainException
{
    public function __construct(public readonly string $productId)
    {
        parent::__construct("Product {$productId} can be counted only once per count.");
    }
}
