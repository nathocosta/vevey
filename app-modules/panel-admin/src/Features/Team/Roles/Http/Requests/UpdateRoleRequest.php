<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Support\RoleRules;
use Vevey\Permissions\Models\Role;

final class UpdateRoleRequest extends FormRequest
{
    public function authorize(#[RouteParameter('role')] Role $role, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $role);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return RoleRules::all();
    }

    public function name(): string
    {
        return $this->safe()->string('name')->toString();
    }

    /**
     * @return list<string>
     */
    public function permissionIds(): array
    {
        /** @var list<string> */
        return $this->safe()->array('permission_ids');
    }
}
