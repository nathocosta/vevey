<?php

declare(strict_types=1);

namespace Vevey\Permissions\Actions;

use Vevey\Permissions\Exceptions\RoleNameTaken;
use Vevey\Permissions\Models\Role;
use Vevey\Permissions\Support\RoleWriter;

final readonly class CreateRole
{
    public function __construct(private RoleWriter $writer) {}

    /**
     * @param  list<string>  $permissionIds
     * @return string the id of the new role
     *
     * @throws RoleNameTaken
     */
    public function handle(string $name, array $permissionIds): string
    {
        return $this->writer->save(new Role, $name, $permissionIds)->id;
    }
}
