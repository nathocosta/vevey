<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Queries;

use App\Models\User;
use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\PanelAdmin\Features\Customers\Customers\Data\CustomerAddressData;
use Vevey\PanelAdmin\Features\Customers\Customers\Data\CustomerContactData;
use Vevey\PanelAdmin\Features\Customers\Customers\Data\CustomerDetailData;

/**
 * One customer with the contacts, retired ones after the active ones, and the addresses, the default first. Nothing
 * changes on a deleted customer until it is restored.
 */
final readonly class CustomerDetailQuery
{
    public function for(Customer $customer, User $user): CustomerDetailData
    {
        $canChange = ! $customer->trashed();
        $contacts = $customer->identities()->orderByRaw('retired_at is not null')->orderBy('type')->orderByDesc('is_primary')->latest()->get();
        $addresses = $customer->addresses()->orderByDesc('is_default')->latest()->get();

        return new CustomerDetailData(
            id: $customer->id,
            name: $customer->name,
            cpf: $customer->cpf,
            email: $customer->email,
            hasAccount: $customer->hasAccount(),
            isDeleted: $customer->trashed(),
            createdAt: $customer->created_at?->toIso8601String(),
            contacts: array_values($contacts->map(CustomerContactData::fromModel(...))->all()),
            addresses: array_values($addresses->map(CustomerAddressData::fromModel(...))->all()),
            canUpdate: $canChange && $user->can('update', $customer),
            canDelete: $canChange && $user->can('delete', $customer),
            canRestore: ! $canChange && $user->can('restore', $customer),
            canAddContact: $canChange && $user->can('create', CustomerIdentity::class),
            canChangeContacts: $canChange && $user->can('update', CustomerIdentity::class),
            canAddAddress: $canChange && $user->can('create', CustomerAddress::class),
            canChangeAddresses: $canChange && $user->can('update', CustomerAddress::class),
            canDeleteAddresses: $canChange && $user->can('delete', CustomerAddress::class),
        );
    }
}
