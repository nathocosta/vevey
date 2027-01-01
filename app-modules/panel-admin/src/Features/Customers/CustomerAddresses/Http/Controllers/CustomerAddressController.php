<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;
use Vevey\Customers\Actions\DeleteAddress;
use Vevey\Customers\Actions\SaveAddress;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests\CreateCustomerAddressRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests\DeleteCustomerAddressRequest;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests\UpdateCustomerAddressRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CustomerRefusal;

/**
 * Orders keep their own copy of the address (ADR 4), so these are edited and deleted freely.
 */
final readonly class CustomerAddressController
{
    use FlashesToast;

    public function store(CreateCustomerAddressRequest $request, Customer $customer, SaveAddress $save): RedirectResponse
    {
        try {
            $save->handle($request->toDto($customer));
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(CustomerRefusal::errors($refusal));
        }

        return $this->back(__('panel-admin::customers.addresses.saved'));
    }

    public function update(UpdateCustomerAddressRequest $request, Customer $customer, CustomerAddress $address, SaveAddress $save): RedirectResponse
    {
        try {
            $save->handle($request->toDto($customer, $address));
        } catch (DomainException|InvalidArgumentException $refusal) {
            return back()->withErrors(CustomerRefusal::errors($refusal));
        }

        return $this->back(__('panel-admin::customers.addresses.saved'));
    }

    public function destroy(DeleteCustomerAddressRequest $request, Customer $customer, CustomerAddress $address, DeleteAddress $delete): RedirectResponse
    {
        try {
            $delete->handle($address->id);
        } catch (CustomerIsDeleted) {
            return $this->refused(CustomerRefusal::deleted());
        }

        return $this->back(__('panel-admin::customers.addresses.deleted'));
    }
}
