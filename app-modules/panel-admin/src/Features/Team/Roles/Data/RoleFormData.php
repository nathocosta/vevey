<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Data;

use Spatie\LaravelData\Data;
use Vevey\Permissions\Enums\Roles;
use Vevey\Permissions\Models\Role;

final class RoleFormData extends Data
{
    /**
     * @param  array<int, string>  $permissionIds
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $label,
        public bool $isBuiltIn,
        public array $permissionIds,
    ) {}

    public static function fromModel(Role $role): self
    {
        return new self(
            id: $role->id,
            name: $role->name,
            label: Roles::tryFrom($role->name)?->getLabel() ?? $role->name,
            isBuiltIn: $role->isBuiltIn(),
            permissionIds: array_values($role->permissions->modelKeys()),
        );
    }
}
