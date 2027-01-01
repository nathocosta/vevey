<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerIdentity;

final class CustomerRowData extends Data
{
    /**
     * Which primary contact the list shows, in order of preference.
     */
    private const array PRIMARY_CONTACT_ORDER = [ContactType::Whatsapp, ContactType::Phone, ContactType::Email, ContactType::Instagram];

    public function __construct(
        public string $id,
        public string $name,
        public ?OptionData $contactType,
        public ?string $contact,
        public ?string $retiredMatch,
        public ?string $cpf,
        public bool $hasAccount,
        public bool $isDeleted,
        public ?string $createdAt,
    ) {}

    public static function fromModel(Customer $customer): self
    {
        $contact = collect(self::PRIMARY_CONTACT_ORDER)
            ->map(static fn (ContactType $type): ?CustomerIdentity => $customer->identities->firstWhere('type', $type))
            ->first(static fn (?CustomerIdentity $identity): bool => $identity instanceof CustomerIdentity);
        $retired = $customer->getAttribute('retired_match');

        return new self(
            id: $customer->id,
            name: $customer->name,
            contactType: $contact instanceof CustomerIdentity ? OptionData::fromEnum($contact->type) : null,
            contact: $contact?->value,
            retiredMatch: is_string($retired) && ! $customer->getAttribute('active_match') ? $retired : null,
            cpf: $customer->cpf,
            hasAccount: $customer->hasAccount(),
            isDeleted: $customer->trashed(),
            createdAt: $customer->created_at?->toIso8601String(),
        );
    }
}
