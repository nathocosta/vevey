<?php

declare(strict_types=1);

use Vevey\Permissions\Actions\CreateRole;
use Vevey\Permissions\Actions\DeleteRole;
use Vevey\Permissions\Actions\UpdateRole;
use Vevey\Permissions\Enums\Roles;
use Vevey\Permissions\Exceptions\RoleIsBuiltIn;
use Vevey\Permissions\Exceptions\RoleNameTaken;
use Vevey\Permissions\Models\Permission;
use Vevey\Permissions\Models\Role;

test('a role is created with its permissions, and a taken name is refused', function (): void {
    $permission = Permission::query()->where('name', 'view_any_products')->firstOrFail();

    $id = resolve(CreateRole::class)->handle(' Estagiário ', [$permission->id]);

    $role = Role::query()->findOrFail($id);
    expect($role->name)->toBe('Estagiário')
        ->and($role->permissions->pluck('name')->all())->toBe(['view_any_products']);
    expect(fn (): string => resolve(CreateRole::class)->handle('Estagiário', []))->toThrow(RoleNameTaken::class);
});

test('a role of the system changes its permissions but not its name, and is not deleted', function (): void {
    $attendant = Role::query()->where('name', Roles::Attendant->value)->firstOrFail();
    $permission = Permission::query()->where('name', 'view_any_products')->firstOrFail();

    resolve(UpdateRole::class)->handle($attendant->id, $attendant->name, [$permission->id]);
    expect($attendant->refresh()->permissions->pluck('name')->all())->toBe(['view_any_products']);

    expect(fn () => resolve(UpdateRole::class)->handle($attendant->id, 'Outro', []))->toThrow(RoleIsBuiltIn::class);
    expect(fn () => resolve(DeleteRole::class)->handle($attendant->id))->toThrow(RoleIsBuiltIn::class);
});

test('a role created by people can be renamed and deleted', function (): void {
    $id = resolve(CreateRole::class)->handle('Estagiário', []);

    resolve(UpdateRole::class)->handle($id, 'Ajudante', []);
    expect(Role::query()->findOrFail($id)->name)->toBe('Ajudante');

    resolve(DeleteRole::class)->handle($id);
    expect(Role::query()->whereKey($id)->exists())->toBeFalse();
});
