<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Data;

use Spatie\LaravelData\Data;

final class CustomerDetailData extends Data
{
    /**
     * @param  array<int, CustomerContactData>  $contacts
     * @param  array<int, CustomerAddressData>  $addresses
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $cpf,
        public ?string $email,
        public bool $hasAccount,
        public bool $isDeleted,
        public ?string $createdAt,
        public array $contacts,
        public array $addresses,
        public bool $canUpdate,
        public bool $canDelete,
        public bool $canRestore,
        public bool $canAddContact,
        public bool $canChangeContacts,
        public bool $canAddAddress,
        public bool $canChangeAddresses,
        public bool $canDeleteAddresses,
    ) {}
}
