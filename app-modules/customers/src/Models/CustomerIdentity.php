<?php

declare(strict_types=1);

namespace Vevey\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Customers\Database\Factories\CustomerIdentityFactory;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Policies\CustomerIdentityPolicy;

/**
 * A contact or channel of a customer (ADR 7): a phone, an email, a WhatsApp number, an Instagram handle. Never a login
 * credential. The value is normalized by its type whenever it or the type changes; a stored value is left alone, so an
 * old value the normalizer no longer accepts can still be retired or demoted. An identity is never deleted: changing a
 * number retires the old identity and adds a new one, so the history of how the customer was reached stays searchable.
 *
 * @property string $id
 * @property string $customer_id
 * @property ContactType $type
 * @property string $value
 * @property ContactSource $source
 * @property bool $is_primary
 * @property Carbon|null $verified_at
 * @property Carbon|null $retired_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Customer $customer
 */
#[UseFactory(CustomerIdentityFactory::class)]
#[UsePolicy(CustomerIdentityPolicy::class)]
#[Fillable(['customer_id', 'type', 'value', 'source', 'is_primary', 'verified_at', 'retired_at'])]
#[Table(name: 'customer_identities')]
final class CustomerIdentity extends Model
{
    /** @use HasFactory<CustomerIdentityFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null;
    }

    /**
     * Takes the contact out of use; a retired contact is never primary.
     */
    public function retire(): void
    {
        $this->update(['is_primary' => false, 'retired_at' => now()]);
    }

    /**
     * @param  Builder<CustomerIdentity>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('retired_at');
    }

    protected static function booted(): void
    {
        self::saving(static function (CustomerIdentity $identity): void {
            if ($identity->isDirty(['type', 'value'])) {
                $identity->value = $identity->type->normalize($identity->value);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ContactType::class,
            'source' => ContactSource::class,
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
            'retired_at' => 'datetime',
        ];
    }
}
