<?php

declare(strict_types=1);

return [
    403 => [
        'title' => 'Not allowed',
        'body' => 'Your role does not let you do this. Ask the Admin if you need access.',
    ],
    404 => [
        'title' => 'Not found',
        'body' => 'What you are looking for no longer exists, or the address is wrong.',
    ],
    419 => [
        'title' => 'The page was open for too long',
        'body' => 'Nothing was saved. Refresh the page and try again.',
    ],
    429 => [
        'title' => 'Too many attempts',
        'body' => 'Wait a minute and try again.',
    ],
    500 => [
        'title' => 'Something went wrong',
        'body' => 'The error was recorded. Try again in a moment.',
    ],
    503 => [
        'title' => 'Under maintenance',
        'body' => 'The system will be back in a few minutes.',
    ],
];
