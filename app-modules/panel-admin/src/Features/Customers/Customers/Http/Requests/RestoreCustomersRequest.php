<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Customers\Models\Customer;

final class RestoreCustomersRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can(count($this->array('ids')) > 1 ? 'restoreAny' : 'restore', Customer::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'list', 'max:100'],
            'ids.*' => ['uuid', 'distinct', Rule::exists('customers', 'id')->whereNotNull('deleted_at')],
        ];
    }

    /**
     * @return list<string>
     */
    public function ids(): array
    {
        /** @var list<string> */
        return $this->safe()->array('ids');
    }
}
