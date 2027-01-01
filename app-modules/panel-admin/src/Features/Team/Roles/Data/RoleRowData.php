<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Data;

use Spatie\LaravelData\Data;
use Vevey\Permissions\Enums\Roles;
use Vevey\Permissions\Models\Role;

final class RoleRowData extends Data
{
    public function __construct(
        public string $id,
        public string $label,
        public int $permissionsCount,
        public bool $isBuiltIn,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(Role $role): self
    {
        return new self(
            id: $role->id,
            label: Roles::tryFrom($role->name)?->getLabel() ?? $role->name,
            permissionsCount: (int) $role->getAttribute('permissions_count'),
            isBuiltIn: $role->isBuiltIn(),
            updatedAt: $role->updated_at?->toIso8601String(),
        );
    }
}
