<?php

declare(strict_types=1);

return [
    'navigation_group' => 'Inventory',
    'levels' => [
        'label' => 'Balance',
        'plural_label' => 'Balances',
    ],
    'movements' => [
        'label' => 'Movement',
        'plural_label' => 'Movements',
    ],
    'fields' => [
        'sku' => 'SKU',
        'product' => 'Product',
        'on_hand' => 'On hand',
        'reserved' => 'Reserved',
        'available' => 'Available',
        'reorder_point' => 'Reorder point',
        'updated_at' => 'Updated',
        'created_at' => 'Date',
        'document' => 'Document',
        'note' => 'Note',
        'items' => 'Items',
        'quantity' => 'Quantity',
        'counted_quantity' => 'Counted',
        'reason' => 'Reason',
        'reason_type' => 'Type',
        'direction' => 'Direction',
        'balance_after' => 'Balance after',
        'origin' => 'Origin',
        'user' => 'User',
    ],
    'filters' => [
        'below_reorder_point' => 'Below reorder point',
        'negative' => 'Negative balance',
    ],
    'origin' => [
        'order' => 'Order :number',
        'count' => 'Count',
        'receipt' => 'Receipt without document',
    ],
    'add_item' => 'Add product',
    'receive' => [
        'label' => 'Receipt',
        'heading' => 'Goods receipt',
        'done' => 'Receipt recorded',
    ],
    'count' => [
        'label' => 'Count',
        'heading' => 'Stock count',
        'description' => 'Type what was counted on the shelf. The system works out the difference and records the adjustment.',
        'note_placeholder' => 'Weekly count',
        'reason_placeholder' => 'broken, expired…',
        'done' => 'Count recorded',
    ],
    'reorder_point_help' => 'Leave empty for no alert.',
    'reorder_point_saved' => 'Reorder point saved',
    'refused' => 'Could not record it',
    'refused_body' => 'Nothing was recorded. Open the form again and check the items.',
    'alerts' => [
        'see_movements' => 'See movements',
        'below_reorder_point' => [
            'title' => ':product is below its reorder point',
            'body' => 'Balance :on_hand, reorder point :reorder_point. Time to restock.',
        ],
        'negative' => [
            'title' => ':product has a negative balance',
            'body' => 'The balance is now :on_hand. Check the shelf and post a receipt or a count.',
        ],
        'diverged' => [
            'title' => 'Balance of :product disagrees with its movements',
            'body' => 'The balance says :cached, but the movements add up to :ledger. Check it and fix it with stock:rebuild.',
        ],
    ],
];
