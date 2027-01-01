<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Permissions\Models\Role;

final class DeleteRoleRequest extends FormRequest
{
    public function authorize(#[RouteParameter('role')] Role $role, #[CurrentUser] User $user): bool
    {
        return $user->can('delete', $role);
    }
}
