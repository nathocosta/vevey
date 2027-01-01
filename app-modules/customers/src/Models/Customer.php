<?php

declare(strict_types=1);

namespace Vevey\Customers\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Vevey\Customers\Database\Factories\CustomerFactory;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\ContactAlreadyInUse;
use Vevey\Customers\Exceptions\CustomerIsDeleted;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Policies\CustomerPolicy;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * A store customer (ADR 7), authenticatable on the `customers` guard. `email` and `password` are the store login and
 * both may be null: a customer met on WhatsApp exists without an account. How to reach the customer lives in
 * `identities`, never in columns here. CPF and email are normalized on write (ContactNormalizer).
 *
 * @property string $id
 * @property string $name
 * @property string|null $cpf
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, CustomerIdentity> $identities
 * @property-read Collection<int, CustomerAddress> $addresses
 */
#[UseFactory(CustomerFactory::class)]
#[UsePolicy(CustomerPolicy::class)]
#[Fillable(['name', 'cpf', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
#[Table(name: 'customers')]
final class Customer extends Authenticatable
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    use HasUuids;
    use Notifiable;
    use SoftDeletes;

    public const int PASSWORD_MIN_LENGTH = 8;

    /** Bcrypt reads no further than this. In bytes: a letter with an accent takes two. */
    public const int PASSWORD_MAX_BYTES = 72;

    /**
     * @return HasMany<CustomerIdentity, $this>
     */
    public function identities(): HasMany
    {
        return $this->hasMany(CustomerIdentity::class);
    }

    /**
     * @return HasMany<CustomerAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class);
    }

    /**
     * Locks the customer row for a change in the current transaction. A deleted customer is read-only until restored.
     *
     * @throws CustomerIsDeleted
     */
    public static function lockForChange(string $customerId): self
    {
        $customer = self::withTrashed()->whereKey($customerId)->lockForUpdate()->firstOrFail();

        throw_if($customer->trashed(), CustomerIsDeleted::class, $customer->id);

        return $customer;
    }

    /**
     * Whether the customer has activated the store login: an email and a password, both.
     */
    public function hasAccount(): bool
    {
        return $this->email !== null && $this->password !== null;
    }

    /**
     * The number to call the customer on: a phone before a WhatsApp, the primary one first.
     */
    public function mainPhone(): ?CustomerIdentity
    {
        return $this->identities()->active()
            ->whereIn('type', [ContactType::Phone, ContactType::Whatsapp])
            ->get()
            ->sortBy(static fn (CustomerIdentity $contact): array => [$contact->type->isWhatsapp(), ! $contact->is_primary, $contact->id])
            ->first();
    }

    /**
     * Adds an active contact. It becomes the primary one of its type when asked, or when the customer has no active
     * contact of that type yet; the previous primary stays active. Runs in its own transaction with the customer row
     * locked (lockForChange), so it is safe to call directly. When another customer activates the same value at the same moment, the
     * database unique index decides and the loser still gets ContactAlreadyInUse.
     *
     * @throws ContactAlreadyInUse when the value is active for any customer, this one included
     * @throws CustomerIsDeleted|InvalidContact
     */
    public function addContact(ContactType $type, string $value, ContactSource $source, bool $makePrimary = false): CustomerIdentity
    {
        $normalized = $type->normalize($value);

        try {
            return DB::transaction(function () use ($type, $normalized, $source, $makePrimary): CustomerIdentity {
                self::lockForChange($this->id);

                $this->ensureContactAvailable($type, $normalized);

                $current = $this->identities()->active()->where('type', $type)->where('is_primary', true)->first();

                if ($current instanceof CustomerIdentity && $makePrimary) {
                    $current->update(['is_primary' => false]);
                }

                return $this->identities()->create([
                    'type' => $type,
                    'value' => $normalized,
                    'source' => $source,
                    'is_primary' => $makePrimary || ! $current instanceof CustomerIdentity,
                ]);
            });
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->ensureContactAvailable($type, $normalized);

            throw $uniqueConstraintViolationException;
        }
    }

    /**
     * Part of the name (case insensitive, accent sensitive), the CPF or any contact, retired ones included, so the staff finds
     * a customer by the number they used to have.
     *
     * @param  Builder<Customer>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = mb_trim($term);
        $candidates = ContactNormalizer::candidates($term);
        $cpf = preg_replace('/\D/', '', $term) ?? '';

        $query->where(function (Builder $query) use ($term, $candidates, $cpf): void {
            $query->where('name', 'ilike', '%' . addcslashes($term, '%_\\') . '%');

            if (mb_strlen($cpf) === 11) {
                $query->orWhere('cpf', $cpf);
            }

            if ($candidates !== []) {
                $query->orWhereHas('identities', function (Builder $identities) use ($candidates): void {
                    $identities->where(function (Builder $identities) use ($candidates): void {
                        foreach ($candidates as $candidate) {
                            $identities->orWhere(fn (Builder $match): Builder => $match->where('type', $candidate['type'])->where('value', $candidate['value']));
                        }
                    });
                });
            }
        });
    }

    /**
     * @throws ContactAlreadyInUse when the value is active for any customer
     */
    private function ensureContactAvailable(ContactType $type, string $normalized): void
    {
        $owner = CustomerIdentity::query()->active()->where('type', $type)->where('value', $normalized)->first();

        if ($owner instanceof CustomerIdentity) {
            throw new ContactAlreadyInUse($type, $normalized, $owner->customer_id);
        }
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function cpf(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => $value === null || mb_trim($value) === '' ? null : ContactNormalizer::cpf($value));
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (?string $value): ?string => $value === null || mb_trim($value) === '' ? null : ContactNormalizer::email($value));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
