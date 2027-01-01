<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;

/**
 * A charge, a payment or a refund of zero or less moves no money.
 */
final class AmountIsNotPositive extends DomainException
{
    public function __construct()
    {
        parent::__construct('The amount must be above zero.');
    }
}
