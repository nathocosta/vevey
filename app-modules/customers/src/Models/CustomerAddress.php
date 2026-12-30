<?php

declare(strict_types=1);

namespace Vevey\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Customers\Database\Factories\CustomerAddressFactory;
use Vevey\Customers\Policies\CustomerAddressPolicy;
use Vevey\Customers\Support\AddressNormalizer;

/**
 * An address the customer saved for later orders. Orders copy it into their own snapshot (ADR 4), so editing or
 * deleting it never changes a past order. The zip code is kept as its 8 digits and the state as an upper case UF
 * (AddressNormalizer); anything else is refused with InvalidAddress.
 *
 * @property string $id
 * @property string $customer_id
 * @property string|null $label
 * @property string $zip_code
 * @property string $street
 * @property string $number
 * @property string|null $complement
 * @property string $district
 * @property string $city
 * @property string $state
 * @property bool $is_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 */
#[UseFactory(CustomerAddressFactory::class)]
#[UsePolicy(CustomerAddressPolicy::class)]
#[Fillable(['customer_id', 'label', 'zip_code', 'street', 'number', 'complement', 'district', 'city', 'state', 'is_default'])]
#[Table(name: 'customer_addresses')]
final class CustomerAddress extends Model
{
    /** @use HasFactory<CustomerAddressFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    /**
     * @return Attribute<string, string>
     */
    protected function zipCode(): Attribute
    {
        return Attribute::make(set: AddressNormalizer::zipCode(...));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function state(): Attribute
    {
        return Attribute::make(set: AddressNormalizer::state(...));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}
