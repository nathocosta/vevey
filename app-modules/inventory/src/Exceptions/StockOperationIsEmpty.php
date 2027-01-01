<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * A receipt, count, sale or return without items moves nothing.
 */
final class StockOperationIsEmpty extends DomainException
{
    public function __construct()
    {
        parent::__construct('A stock operation needs at least one item.');
    }
}
