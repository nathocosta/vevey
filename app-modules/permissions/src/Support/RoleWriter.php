<?php

declare(strict_types=1);

namespace Vevey\Permissions\Support;

use App\Support\DomainText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Permissions\Exceptions\RoleIsBuiltIn;
use Vevey\Permissions\Exceptions\RoleNameTaken;
use Vevey\Permissions\Models\Permission;
use Vevey\Permissions\Models\Role;

/**
 * The rules every write of a role follows. Internal to the module: callers use the Actions.
 */
final class RoleWriter
{
    private const string GUARD = 'web';

    /**
     * @param  list<string>  $permissionIds
     *
     * @throws RoleNameTaken|RoleIsBuiltIn
     */
    public function save(Role $role, string $name, array $permissionIds): Role
    {
        $name = DomainText::required('name', $name);
        throw_if($role->exists && $role->isBuiltIn() && $role->name !== $name, RoleIsBuiltIn::class, $role->name);
        throw_if(
            Role::query()->where('name', $name)->where('guard_name', self::GUARD)->whereKeyNot($role->getKey())->exists(),
            RoleNameTaken::class,
            $name,
        );

        try {
            DB::transaction(static function () use ($role, $name, $permissionIds): void {
                $role->fill(['name' => $name, 'guard_name' => self::GUARD])->save();
                $role->syncPermissions(Permission::query()->where('guard_name', self::GUARD)->whereKey($permissionIds)->get());
            });
        } catch (UniqueConstraintViolationException) {
            throw new RoleNameTaken($name);
        }

        return $role;
    }
}
