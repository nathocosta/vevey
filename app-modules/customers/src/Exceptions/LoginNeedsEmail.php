<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * The store login is the email: a password alone opens no account.
 */
final class LoginNeedsEmail extends DomainException
{
    public function __construct()
    {
        parent::__construct('A store login needs an email besides the password.');
    }
}
