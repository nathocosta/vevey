<?php

declare(strict_types=1);

namespace Vevey\Inventory\Exceptions;

use DomainException;

/**
 * A reorder point is zero or more; to stop the alert, clear it.
 */
final class ReorderPointIsNegative extends DomainException
{
    public function __construct(public readonly int $reorderPoint)
    {
        parent::__construct('A reorder point cannot be negative.');
    }
}
