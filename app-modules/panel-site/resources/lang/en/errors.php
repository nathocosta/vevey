<?php

declare(strict_types=1);

return [
    403 => ['title' => 'You cannot open this page', 'body' => 'Go back to the start and carry on with your party.'],
    404 => ['title' => 'We could not find this page', 'body' => 'The product is no longer for sale or the address is wrong.'],
    419 => ['title' => 'The page was open for too long', 'body' => 'Nothing was sent. Refresh the page and try again.'],
    429 => ['title' => 'Too many attempts', 'body' => 'Wait a few minutes and try again.'],
    500 => ['title' => 'Something went wrong in the store', 'body' => 'The error was recorded. Try again shortly.'],
    503 => ['title' => 'The store is under maintenance', 'body' => 'We will be back in a few minutes.'],
];
