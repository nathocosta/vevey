<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Vevey\Permissions\Enums\Roles;
use Vevey\Permissions\Models\Permission;
use Vevey\Permissions\Models\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('the roles are forbidden to everyone but the super admin', function (Roles $role): void {
    actingAs(staffWithRole($role));

    get(route('admin.roles.index'))->assertForbidden();
    post(route('admin.roles.store'), ['name' => 'estoquista', 'permission_ids' => []]);

    expect(Role::query()->where('name', 'estoquista')->exists())->toBeFalse();
})->with([Roles::Admin, Roles::Attendant, Roles::Logistics]);

test('the super admin creates a role with permissions, edits it and deletes it', function (): void {
    actingAs(staffWithRole(Roles::SuperAdmin));
    $list = Permission::findByName('view_any_users');
    $view = Permission::findByName('view_users');

    get(route('admin.roles.create'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('groups.0.resources.0.permissions.0'));
    post(route('admin.roles.store'), ['name' => 'estoquista', 'permission_ids' => [$list->id]])->assertRedirect(route('admin.roles.index'));
    $role = Role::findByName('estoquista');
    expect($role->permissions->pluck('name')->all())->toBe(['view_any_users']);

    get(route('admin.roles.edit', $role))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('role.permissionIds', [$list->id]));
    put(route('admin.roles.update', $role), ['name' => 'estoque', 'permission_ids' => [$view->id]])->assertSessionHasNoErrors();
    expect($role->fresh()?->name)->toBe('estoque')
        ->and($role->fresh()?->permissions->pluck('name')->all())->toBe(['view_users']);

    delete(route('admin.roles.destroy', $role))->assertRedirect(route('admin.roles.index'));
    expect($role->fresh())->toBeNull();
});

test('a role of the system changes its permissions, never its name, and is not deleted', function (): void {
    actingAs(staffWithRole(Roles::SuperAdmin));
    $role = Role::findByName(Roles::Logistics->value);
    $permission = Permission::findByName('view_users');

    put(route('admin.roles.update', $role), ['name' => $role->name, 'permission_ids' => [$permission->id]])->assertSessionHasNoErrors();
    put(route('admin.roles.update', $role), ['name' => 'outro', 'permission_ids' => []])->assertSessionHasErrors('name');

    delete(route('admin.roles.destroy', $role))->assertInertiaFlash('toast.title', __('panel-admin::actions.deletion_blocked'));

    expect($role->fresh()?->name)->toBe(Roles::Logistics->value)
        ->and($role->fresh()?->permissions->pluck('name')->all())->toBe(['view_users']);
});

test('two roles do not share a name', function (): void {
    actingAs(staffWithRole(Roles::SuperAdmin));

    post(route('admin.roles.store'), ['name' => Roles::Logistics->value, 'permission_ids' => []])->assertSessionHasErrors('name');
});
