<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\Models\CustomerAddress;

final class DeleteCustomerAddressRequest extends FormRequest
{
    public function authorize(#[RouteParameter('address')] CustomerAddress $address, #[CurrentUser] User $user): bool
    {
        return $user->can('delete', $address);
    }
}
