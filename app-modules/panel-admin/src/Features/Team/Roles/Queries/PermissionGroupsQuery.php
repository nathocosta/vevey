<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Queries;

use App\Data\Support\OptionData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Vevey\PanelAdmin\Features\Team\Roles\Data\PermissionGroupData;
use Vevey\PanelAdmin\Features\Team\Roles\Data\PermissionResourceData;
use Vevey\Permissions\Enums\PermissionsEnum;
use Vevey\Permissions\Models\Permission;

/**
 * Every permission, by module and then by what it is about, for the form of a role.
 */
final readonly class PermissionGroupsQuery
{
    /**
     * @return list<PermissionGroupData>
     */
    public function all(): array
    {
        $order = array_flip(array_column(PermissionsEnum::cases(), 'value'));

        return array_values(Permission::query()->get()
            ->sortBy(static fn (Permission $permission): int => $order[$permission->action->value])
            ->groupBy('resource_group')
            ->sortKeys()
            ->map(fn (Collection $permissions, string $group): PermissionGroupData => new PermissionGroupData(
                label: $this->label('groups', $group),
                resources: array_values($permissions->groupBy('resource_model')
                    ->map(fn (Collection $ofModel, string $model): PermissionResourceData => new PermissionResourceData(
                        label: $this->label('resources', $model),
                        permissions: array_values($ofModel->map(static fn (Permission $permission): OptionData => new OptionData($permission->id, $permission->action->getLabel()))->all()),
                    ))
                    ->sortBy('label')
                    ->all()),
            ))
            ->all());
    }

    /**
     * A new model shows by its class name until someone gives it a name in the texts.
     */
    private function label(string $list, string $key): string
    {
        $text = "panel-admin::roles.{$list}.{$key}";

        return Lang::has($text) ? __($text) : $key;
    }
}
