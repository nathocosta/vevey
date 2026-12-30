<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Carbon\CarbonImmutable;
use LogicException;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * A customer as another module sees it, e.g. orders taking the buyer snapshot (ADR 4). `contacts` lists every
 * identity, retired ones included (their `retiredAt` is set), primary ones first.
 */
final readonly class CustomerData
{
    /**
     * @param  list<ContactData>  $contacts
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $cpf,
        public ?string $email,
        public bool $hasAccount,
        public ?CarbonImmutable $deletedAt,
        public array $contacts,
    ) {}

    /**
     * The customer's identities must be loaded already: a DTO never queries the database.
     */
    public static function fromModel(Customer $customer): self
    {
        throw_unless($customer->relationLoaded('identities'), LogicException::class, 'Load the customer identities before building CustomerData.');

        $identities = $customer->identities
            ->sortBy([
                fn (CustomerIdentity $a, CustomerIdentity $b): int => $a->isRetired() <=> $b->isRetired(),
                fn (CustomerIdentity $a, CustomerIdentity $b): int => $b->is_primary <=> $a->is_primary,
            ]);

        return new self(
            id: $customer->id,
            name: $customer->name,
            cpf: $customer->cpf,
            email: $customer->email,
            hasAccount: $customer->hasAccount(),
            deletedAt: $customer->deleted_at?->toImmutable(),
            contacts: array_values($identities->map(ContactData::fromModel(...))->all()),
        );
    }
}
