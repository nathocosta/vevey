<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\Models\CustomerIdentity;

final class RetireCustomerContactRequest extends FormRequest
{
    public function authorize(#[RouteParameter('identity')] CustomerIdentity $identity, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $identity);
    }
}
