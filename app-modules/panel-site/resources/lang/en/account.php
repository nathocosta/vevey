<?php

declare(strict_types=1);

return [
    'invalid_phone' => 'Type the phone with its area code, like (11) 91234-5678.',
    'invalid_email' => 'Type a valid email, like name@example.com.',
    'email_taken' => 'This email is already registered in the store. Sign in with it or get a link to create the password.',
    'phone_taken' => 'This phone already belongs to another account. Use another number.',
    'saved' => 'Details saved',
    'wrong_password' => 'This is not your current password.',
    'password_changed' => 'Password changed',
    'password_hint' => 'At least :min characters.',
    'password_too_long' => 'Use a shorter password: up to :max letters and numbers. A letter with an accent counts as two.',
    'password_set' => 'Password saved',
    'password_link' => [
        'greeting' => 'Hello!',
        'expires' => 'The link is good for :hours hours and works once.',
        'first' => [
            'subject' => 'Create your password at :shop',
            'body' => 'You are registered at :shop. Confirm this email is yours and choose a password to buy on the site.',
            'action' => 'Create password',
            'ignore' => 'If you did not register at the shop, ignore this email.',
        ],
        'forgotten' => [
            'subject' => 'Choose another password at :shop',
            'body' => 'We received a request to change the password of your account at :shop.',
            'action' => 'Choose another password',
            'ignore' => 'If it was not you, ignore this email. Your password stays the same.',
        ],
    ],
    'order_cancelled' => 'Order cancelled',
    'order_paid' => 'This order is already paid',
    'order_paid_body' => 'It was not cancelled. To give it up, talk to the shop.',
];
