<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use DomainException;

/**
 * An order sells at least one product.
 */
final class OrderIsEmpty extends DomainException
{
    public function __construct()
    {
        parent::__construct('An order needs at least one item.');
    }
}
