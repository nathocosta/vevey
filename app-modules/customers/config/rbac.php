<?php

declare(strict_types=1);

use Vevey\Customers\Models\Customer;
use Vevey\Customers\Models\CustomerAddress;
use Vevey\Customers\Models\CustomerIdentity;
use Vevey\Permissions\Enums\PermissionsEnum;
use Vevey\Permissions\Enums\Roles;

/*
 * Role => [Model::class => [PermissionsEnum, ...]] for the models of this module.
 * The owner manages customers and restores deleted ones; the attendant registers and updates customers met at the
 * counter or on WhatsApp but deletes nothing; logistics only reads. Contacts are never deleted, only retired (an update),
 * so nobody gets delete on identities. Nobody deletes a customer for good, the super admin included (CustomerPolicy).
 */
$read = [PermissionsEnum::ViewAny, PermissionsEnum::View];
$write = [...$read, PermissionsEnum::Create, PermissionsEnum::Update];

return [
    'permissions' => [
        Roles::Admin->value => [
            Customer::class => [...$write, PermissionsEnum::Delete, PermissionsEnum::Restore],
            CustomerIdentity::class => $write,
            CustomerAddress::class => [...$write, PermissionsEnum::Delete],
        ],
        Roles::Attendant->value => [
            Customer::class => $write,
            CustomerIdentity::class => $write,
            CustomerAddress::class => $write,
        ],
        Roles::Logistics->value => [
            Customer::class => $read,
            CustomerIdentity::class => $read,
            CustomerAddress::class => $read,
        ],
    ],
];
