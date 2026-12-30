<?php

declare(strict_types=1);

use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Permissions\Enums\PermissionsEnum;
use Vevey\Permissions\Enums\Roles;

/*
 * Role => [Model::class => [PermissionsEnum, ...]] for the models of this module (decided 2026-12-20).
 * Payments and refunds are financial records written only by the Actions; staff reads them. Refunding reuses CRUD:
 * creating a refund (`create_payment_refunds`) is giving money back, and only the owner may. Webhook notices
 * (PaymentEvent) stay with the super admin, who gets every permission from the sync.
 */
$read = [PermissionsEnum::ViewAny, PermissionsEnum::View];
$readPayments = [
    Payment::class => $read,
    PaymentRefund::class => $read,
];

return [
    'permissions' => [
        Roles::Admin->value => [
            ...$readPayments,
            PaymentRefund::class => [...$read, PermissionsEnum::Create],
        ],
        Roles::Attendant->value => $readPayments,
        Roles::Logistics->value => $readPayments,
    ],
];
