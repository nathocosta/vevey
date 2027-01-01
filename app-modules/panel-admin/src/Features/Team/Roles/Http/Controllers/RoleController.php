<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\PanelAdmin\Features\Team\Roles\Data\RoleFormData;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\CreateRoleRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\DeleteRoleRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\EditRoleRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\ListRolesRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\NewRoleRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Http\Requests\UpdateRoleRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Queries\PermissionGroupsQuery;
use Vevey\PanelAdmin\Features\Team\Roles\Queries\RoleQuery;
use Vevey\Permissions\Actions\CreateRole;
use Vevey\Permissions\Actions\DeleteRole;
use Vevey\Permissions\Actions\UpdateRole;
use Vevey\Permissions\Exceptions\RoleIsBuiltIn;
use Vevey\Permissions\Exceptions\RoleNameTaken;
use Vevey\Permissions\Models\Role;

final readonly class RoleController
{
    use FlashesToast;

    public function index(ListRolesRequest $request, RoleQuery $roles): Response
    {
        return Inertia::render('roles/index', ['roles' => $roles->all()]);
    }

    public function create(NewRoleRequest $request, PermissionGroupsQuery $permissions): Response
    {
        return Inertia::render('roles/create', ['groups' => $permissions->all()]);
    }

    public function store(CreateRoleRequest $request, CreateRole $create): RedirectResponse
    {
        try {
            $create->handle($request->name(), $request->permissionIds());
        } catch (RoleNameTaken) {
            return back()->withErrors(['name' => __('panel-admin::roles.errors.name_taken')]);
        }

        $this->toast(__('panel-admin::roles.created'));

        return to_route('admin.roles.index');
    }

    public function edit(EditRoleRequest $request, Role $role, PermissionGroupsQuery $permissions): Response
    {
        return Inertia::render('roles/edit', [
            'role' => RoleFormData::fromModel($role),
            'groups' => $permissions->all(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role, UpdateRole $update): RedirectResponse
    {
        try {
            $update->handle($role->id, $request->name(), $request->permissionIds());
        } catch (RoleNameTaken) {
            return back()->withErrors(['name' => __('panel-admin::roles.errors.name_taken')]);
        } catch (RoleIsBuiltIn) {
            return back()->withErrors(['name' => __('panel-admin::roles.errors.built_in')]);
        }

        return $this->back(__('panel-admin::roles.saved'));
    }

    public function destroy(DeleteRoleRequest $request, Role $role, DeleteRole $delete): RedirectResponse
    {
        try {
            $delete->handle($role->id);
        } catch (RoleIsBuiltIn) {
            return $this->refused(__('panel-admin::actions.deletion_blocked'), __('panel-admin::roles.errors.built_in'));
        }

        $this->toast(__('panel-admin::roles.deleted'));

        return to_route('admin.roles.index');
    }
}
