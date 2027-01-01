<?php

declare(strict_types=1);

namespace Vevey\Permissions\Exceptions;

use DomainException;

/**
 * The roles of the Roles enum are named in the code and recreated by sync:permissions: they cannot be renamed or deleted.
 */
final class RoleIsBuiltIn extends DomainException
{
    public function __construct(public readonly string $name)
    {
        parent::__construct("The role \"{$name}\" is part of the system.");
    }
}
