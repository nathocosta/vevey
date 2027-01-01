<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * The link to set the password was used, replaced by a newer one, is too old or was never given for this email.
 */
final class PasswordLinkExpired extends DomainException
{
    public function __construct()
    {
        parent::__construct('The link to set the password is no longer valid.');
    }
}
