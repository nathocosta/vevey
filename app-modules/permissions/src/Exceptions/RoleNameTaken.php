<?php

declare(strict_types=1);

namespace Vevey\Permissions\Exceptions;

use DomainException;

final class RoleNameTaken extends DomainException
{
    public function __construct(public readonly string $name)
    {
        parent::__construct("There is already a role named \"{$name}\".");
    }
}
