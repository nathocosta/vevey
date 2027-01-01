<?php

declare(strict_types=1);

use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Permissions\Enums\PermissionsEnum;
use Vevey\Permissions\Enums\Roles;

/*
 * Role => [Model::class => [PermissionsEnum, ...]] for the models of this module.
 * Orders are written only by the Actions; staff reads them. Creating one (`create_orders`) is selling at the counter: the
 * owner and the attendant do it. Updating one (`update_orders`) is walking it along separation and delivery: everyone does.
 */
$read = [PermissionsEnum::ViewAny, PermissionsEnum::View];
$prepare = [
    Order::class => [...$read, PermissionsEnum::Update],
    OrderItem::class => $read,
    OrderStatusHistory::class => $read,
];
$sell = [...$prepare, Order::class => [...$read, PermissionsEnum::Create, PermissionsEnum::Update]];

return [
    'permissions' => [
        Roles::Admin->value => $sell,
        Roles::Attendant->value => $sell,
        Roles::Logistics->value => $prepare,
    ],
];
