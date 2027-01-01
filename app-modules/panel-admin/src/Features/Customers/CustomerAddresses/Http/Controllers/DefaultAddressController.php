<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Controllers;

use App\Http\Controllers\Concerns\FlashesToast;
use Illuminate\Http\RedirectResponse;
use Vevey\Customers\Actions\SetDefaultAddress;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\PanelAdmin\Features\Customers\CustomerAddresses\Http\Requests\SetDefaultAddressRequest;
use Vevey\PanelAdmin\Features\Customers\Customers\Support\CustomerRefusal;

final readonly class DefaultAddressController
{
    use FlashesToast;

    public function __invoke(SetDefaultAddressRequest $request, Customer $customer, CustomerAddress $address, SetDefaultAddress $setDefault): RedirectResponse
    {
        try {
            $setDefault->handle($address->id);
        } catch (CustomerIsDeleted) {
            return $this->refused(CustomerRefusal::deleted());
        }

        return $this->back(__('panel-admin::customers.addresses.made_default'));
    }
}
