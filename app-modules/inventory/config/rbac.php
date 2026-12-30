<?php

declare(strict_types=1);

use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Permissions\Enums\PermissionsEnum;
use Vevey\Permissions\Enums\Roles;

/*
 * Role => [Model::class => [PermissionsEnum, ...]] for the models of this module (decided 2026-12-20).
 * Non-CRUD actions reuse CRUD permissions: creating a stock operation is posting a receipt or a count, updating a
 * balance is setting its reorder point. Movements, balances and reservations are written only by the Actions, so the
 * policies refuse every other write whatever the role.
 */
$read = [PermissionsEnum::ViewAny, PermissionsEnum::View];
$readEverything = [
    StockOperation::class => $read,
    StockMovement::class => $read,
    StockLevel::class => $read,
    StockReservation::class => $read,
];

return [
    'permissions' => [
        Roles::Admin->value => [
            ...$readEverything,
            StockOperation::class => [...$read, PermissionsEnum::Create],
            StockLevel::class => [...$read, PermissionsEnum::Update],
        ],
        Roles::Logistics->value => [
            ...$readEverything,
            StockOperation::class => [...$read, PermissionsEnum::Create],
        ],
        Roles::Attendant->value => $readEverything,
    ],
];
