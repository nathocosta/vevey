<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\PanelAdmin\Features\Team\Roles\Support\RoleRules;
use Vevey\Permissions\Models\Role;

final class CreateRoleRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Role::class);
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
