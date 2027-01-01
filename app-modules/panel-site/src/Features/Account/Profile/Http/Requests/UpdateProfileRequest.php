<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Profile\Http\Requests;

use App\Support\DomainText;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Customers\DTOs\UpdateOwnAccountData;
use Vevey\Customers\Enums\ContactType;
use Vevey\PanelSite\Shared\Support\ContactRule;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:' . DomainText::MAX],
            // Blank takes the number away, so a form without the field is refused.
            'phone' => ['present', 'nullable', 'string', 'max:30', new ContactRule(ContactType::Phone)],
        ];
    }

    public function toDto(): UpdateOwnAccountData
    {
        $input = $this->safe();

        return new UpdateOwnAccountData(
            customerId: CurrentCustomer::getOrFail()->id,
            name: $input->string('name')->toString(),
            phone: $input->string('phone')->toString(),
        );
    }
}
