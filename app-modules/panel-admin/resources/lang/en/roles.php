<?php

declare(strict_types=1);

return [
    'created' => 'Role created',
    'saved' => 'Role saved',
    'deleted' => 'Role deleted',
    'errors' => [
        'name_taken' => 'There is already a role with this name.',
        'built_in' => 'The system uses this role: its permissions can change, but it cannot be renamed or deleted.',
    ],
    'groups' => [
        'App' => 'General',
        'Catalog' => 'Catalog',
        'Customers' => 'Customers',
        'Inventory' => 'Stock',
        'Orders' => 'Orders',
        'Payments' => 'Payments',
        'Permissions' => 'Roles and permissions',
        'Shared' => 'System',
    ],
    'resources' => [
        'User' => 'Staff',
        'Media' => 'Files',
        'Product' => 'Products',
        'Category' => 'Categories',
        'Attribute' => 'Attributes',
        'AttributeValue' => 'Attribute values',
        'Customer' => 'Customers',
        'CustomerIdentity' => 'Customer contacts',
        'CustomerAddress' => 'Customer addresses',
        'StockLevel' => 'Balances',
        'StockMovement' => 'Movements',
        'StockOperation' => 'Receipts and counts',
        'StockReservation' => 'Reservations',
        'Order' => 'Orders',
        'OrderItem' => 'Order items',
        'OrderStatusHistory' => 'Order history',
        'Payment' => 'Payments',
        'PaymentEvent' => 'Provider notices',
        'PaymentRefund' => 'Refunds',
        'Role' => 'Roles',
        'Permission' => 'Permissions',
        'OutboxMessage' => 'Internal messages',
    ],
];
