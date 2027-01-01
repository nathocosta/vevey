<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Support;

use Illuminate\Validation\Rule;

final class RoleRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function all(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'permission_ids' => ['present', 'array', 'list'],
            'permission_ids.*' => ['uuid', 'distinct', Rule::exists('rbac_permissions', 'id')],
        ];
    }
}
