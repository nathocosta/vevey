<?php

declare(strict_types=1);

namespace Vevey\Orders\Exceptions;

use Brick\Money\Money;
use DomainException;

/**
 * The order no longer costs what the customer saw, for more or for less: no order is placed. The checkout shows the new
 * total and the customer confirms again, with the same order id (ADR 4, decided 2027-01-01).
 */
final class PriceChanged extends DomainException
{
    public function __construct(public readonly Money $expectedTotal, public readonly Money $currentTotal)
    {
        parent::__construct("The order costs {$currentTotal}, not the {$expectedTotal} the customer saw.");
    }
}
