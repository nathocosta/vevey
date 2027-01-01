<?php

declare(strict_types=1);

return [
    'paid_twice' => 'This order was paid more than once. The owner needs to refund one of the payments.',
    'by_the_system' => 'Customer or system',
    'see_order' => 'See order',
    'advance' => [
        'preparing' => 'Start preparing',
        'ready' => 'Mark as ready',
        'shipped' => 'Mark as shipped',
        'delivered' => 'Mark as delivered',
        'none' => 'Advance',
        'done' => 'Order updated: :status',
    ],
    'take_stock' => [
        'done' => 'Stock taken. The order can be prepared.',
        'waiting' => 'Paid after its reservation expired: no stock was taken. The owner decides whether to deliver or refund.',
        'paid_after_cancelled' => 'Paid after the order was cancelled: nothing will be delivered. The owner needs to refund it.',
    ],
    'refund' => [
        'label' => 'Refund',
        'description' => 'The money goes back to the customer. The stock does not come back by itself: if the goods stayed in the shop, adjust it with a count.',
        'succeeded' => 'Refund made',
        'pending' => 'Refund requested. The provider has not confirmed it yet.',
        'failed' => 'The provider refused the refund. Nothing went back.',
        'not_refundable' => 'The amount is more than is left to refund, or the payment changed. Check it and try again.',
    ],
    'refused' => [
        'title' => 'Could not finish',
        'changed' => 'The order changed while the screen was open. Check its current status.',
    ],
    'pos' => [
        'walk_in' => 'Counter customer',
        'done' => 'Sale :number recorded: :total',
        'already_recorded' => 'This sale was already recorded',
        'already_recorded_body' => 'What was changed since is not in it. Check the order before selling again.',
        'not_for_sale' => 'No longer for sale: :products. Take it off the list and try again.',
        'refused_body' => 'A product is no longer for sale or the data does not match. Check the items and try again.',
    ],
    'alerts' => [
        'paid_twice' => [
            'title' => 'Order :number paid more than once',
            'body' => 'Two charges of the same order were paid. Check them and refund one.',
        ],
        'paid_without_stock' => [
            'title' => 'Order :number paid without a stock reservation',
            'body' => 'The payment was confirmed after the reservation expired, and no stock was taken. Decide whether to deliver or refund.',
            'body_cancelled' => 'The payment was confirmed after the order was cancelled for lack of payment. Check it and refund.',
        ],
    ],
];
