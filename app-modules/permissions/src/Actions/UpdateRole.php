<?php

declare(strict_types=1);

namespace Vevey\Permissions\Actions;

use Vevey\Permissions\Exceptions\RoleIsBuiltIn;
use Vevey\Permissions\Exceptions\RoleNameTaken;
use Vevey\Permissions\Models\Role;
use Vevey\Permissions\Support\RoleWriter;

/**
 * Changes the permissions of a role, and its name when the system does not depend on it.
 */
final readonly class UpdateRole
{
    public function __construct(private RoleWriter $writer) {}

    /**
     * @param  list<string>  $permissionIds
     *
     * @throws RoleNameTaken|RoleIsBuiltIn
     */
    public function handle(string $roleId, string $name, array $permissionIds): void
    {
        $this->writer->save(Role::query()->findOrFail($roleId), $name, $permissionIds);
    }
}
