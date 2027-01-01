<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\Models\Customer;

final class ShowCustomerRequest extends FormRequest
{
    public function authorize(#[RouteParameter('customer')] Customer $customer, #[CurrentUser] User $user): bool
    {
        return $user->can('view', $customer);
    }
}
