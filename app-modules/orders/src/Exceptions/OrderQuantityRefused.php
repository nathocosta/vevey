<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * The quantity of a product in an order goes from one to a limit that only a typing mistake passes.
 */
final class OrderQuantityRefused extends DomainException
{
    public function __construct(public readonly string $productId, public readonly int $quantity, public readonly int $max)
    {
        parent::__construct("An order takes from 1 to {$max} of product {$productId}, not {$quantity}.");
    }
}
