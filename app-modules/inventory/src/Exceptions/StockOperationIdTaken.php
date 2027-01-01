<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * The id already belongs to an operation of the other type, so this is not the same submit again.
 */
final class StockOperationIdTaken extends DomainException
{
    public function __construct(public readonly string $operationId)
    {
        parent::__construct("Stock operation {$operationId} already exists with another type.");
    }
}
