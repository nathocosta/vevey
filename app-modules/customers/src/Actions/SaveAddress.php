<?php

declare(strict_types=1);

namespace Vevey\Customers\Actions;

use App\Exceptions\TextIsBlank;
use App\Exceptions\TextIsTooLong;
use App\Support\DomainText;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\DTOs\AddressData;
use Vevey\Customers\DTOs\SaveAddressData;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidAddress;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;

/**
 * Adds an address to a customer or changes one of theirs. It becomes the default when asked or when the customer has
 * no default yet; the default address stays default when edited. Zip code and state are validated by the model
 * (AddressNormalizer).
 */
final class SaveAddress
{
    /**
     * @throws InvalidAddress|CustomerIsDeleted|TextIsBlank|TextIsTooLong
     */
    public function handle(SaveAddressData $data): AddressData
    {
        return DB::transaction(function () use ($data): AddressData {
            $customer = Customer::lockForChange($data->customerId);

            $address = $data->addressId === null
                ? new CustomerAddress(['customer_id' => $customer->id])
                : $customer->addresses()->findOrFail($data->addressId);

            $hasOtherDefault = $customer->addresses()->where('is_default', true)->whereKeyNot($address->getKey())->exists();
            $makeDefault = $data->makeDefault || $address->is_default || ! $hasOtherDefault;

            if ($makeDefault && $hasOtherDefault) {
                $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
            }

            $address->fill([
                'label' => DomainText::optional('label', $data->label),
                'zip_code' => $data->zipCode,
                'street' => DomainText::required('street', $data->street),
                'number' => DomainText::required('number', $data->number),
                'complement' => DomainText::optional('complement', $data->complement),
                'district' => DomainText::required('district', $data->district),
                'city' => DomainText::required('city', $data->city),
                'state' => $data->state,
                'is_default' => $makeDefault,
            ])->save();

            return AddressData::fromModel($address);
        });
    }
}
