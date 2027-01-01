<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Permissions\Models\Role;

final class NewRoleRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Role::class);
    }
}
