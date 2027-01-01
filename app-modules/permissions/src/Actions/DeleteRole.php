<?php

declare(strict_types=1);

namespace Vevey\Permissions\Actions;

use Vevey\Permissions\Exceptions\RoleIsBuiltIn;
use Vevey\Permissions\Models\Role;

/**
 * Deletes a role the system does not depend on. Whoever had it loses its permissions.
 */
final class DeleteRole
{
    /**
     * @throws RoleIsBuiltIn
     */
    public function handle(string $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);
        throw_if($role->isBuiltIn(), RoleIsBuiltIn::class, $role->name);
        $role->delete();
    }
}
