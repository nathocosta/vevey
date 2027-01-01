<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;
use Vevey\Customers\Actions\AddContact;
use Vevey\Customers\Actions\ReplaceContact;
use Vevey\Customers\Actions\RetireContact;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests\AddCustomerContactRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests\ReplaceCustomerContactRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Http\Requests\RetireCustomerContactRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerContacts\Support\ContactRefusal;

/**
 * Contacts are never edited nor deleted (ADR 7): the staff adds one, replaces it (retires the old and adds the new) or
 * retires it.
 */
final readonly class CustomerContactController
{
    use FlashesToast;

    public function store(AddCustomerContactRequest $request, Customer $customer, AddContact $add): RedirectResponse
    {
        try {
            $add->handle($request->toDto($customer));
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(ContactRefusal::errors($refusal, $customer));
        }

        return $this->back(__('panel-admin::customers.identities.added'));
    }

    public function update(ReplaceCustomerContactRequest $request, Customer $customer, CustomerIdentity $identity, ReplaceContact $replace): RedirectResponse
    {
        try {
            $replace->handle($request->toDto($identity));
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(ContactRefusal::errors($refusal, $customer));
        }

        return $this->back(__('panel-admin::customers.identities.replaced'));
    }

    public function destroy(RetireCustomerContactRequest $request, Customer $customer, CustomerIdentity $identity, RetireContact $retire): RedirectResponse
    {
        try {
            $retire->handle($identity->id);
        } catch (DomainException $domainException) {
            return $this->refused(ContactRefusal::message($domainException, $customer));
        }

        return $this->back(__('panel-admin::customers.identities.retired'));
    }
}
