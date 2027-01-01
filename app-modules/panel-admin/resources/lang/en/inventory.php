<?php

declare(strict_types=1);

return [
    'origin' => [
        'order' => 'Order :number',
        'count' => 'Count',
        'receipt' => 'Receipt without document',
    ],
    'receive' => [
        'done' => 'Receipt recorded',
    ],
    'count' => [
        'done' => 'Count recorded',
    ],
    'reorder_point_saved' => 'Reorder point saved',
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
