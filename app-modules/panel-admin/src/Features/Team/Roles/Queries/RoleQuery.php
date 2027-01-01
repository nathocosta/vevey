<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Queries;

use Vevey\PanelAdmin\Features\Team\Roles\Data\RoleRowData;
use Vevey\Permissions\Models\Role;

final readonly class RoleQuery
{
    /**
     * @return list<RoleRowData>
     */
    public function all(): array
    {
        return array_values(Role::query()->withCount('permissions')->orderBy('name')->get()->map(RoleRowData::fromModel(...))->all());
    }
}
