<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | The addresses of the proxy or load balancer in front of the application,
    | separated by commas, or "*" when only the proxy can reach it. Without
    | this every visitor behind it has the same IP address, and shares the
    | limits counted by address. Empty when nothing stands in between.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
