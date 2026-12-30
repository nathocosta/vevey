<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use LogicException;

/**
 * A provider payment was about to be opened, queried, refunded or cancelled with no provider bound (production before
 * an integration). Counter payments never need one.
 */
final class NoPaymentProvider extends LogicException
{
    public function __construct()
    {
        parent::__construct('No payment provider is bound.');
    }
}
