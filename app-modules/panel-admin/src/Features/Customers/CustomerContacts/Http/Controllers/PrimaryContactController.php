<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Vevey\Customers\Actions\SetPrimaryContact;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests\SetPrimaryContactRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Support\ContactRefusal;

final readonly class PrimaryContactController
{
    use FlashesToast;

    public function __invoke(SetPrimaryContactRequest $request, Customer $customer, CustomerIdentity $identity, SetPrimaryContact $setPrimary): RedirectResponse
    {
        try {
            $setPrimary->handle($identity->id);
        } catch (DomainException $domainException) {
            return $this->refused(ContactRefusal::message($domainException, $customer));
        }

        return $this->back(__('panel-admin::customers.identities.made_primary'));
    }
}
