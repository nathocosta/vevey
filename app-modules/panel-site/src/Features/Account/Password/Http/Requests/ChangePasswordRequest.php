<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Password\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Vevey\Customers\DTOs\ChangePasswordData;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final class ChangePasswordRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:1024'],
            'password' => ['required', 'string', 'max:72', Password::min(8)],
        ];
    }

    public function toDto(): ChangePasswordData
    {
        $input = $this->safe();

        return new ChangePasswordData(
            customerId: CurrentCustomer::getOrFail()->id,
            currentPassword: $input->string('current_password')->toString(),
            newPassword: $input->string('password')->toString(),
        );
    }
}
