<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;
use Override;

/**
 * Text that is not UTF-8, or has a null byte, makes Postgres fail the query that receives it. No person types that, so it is
 * replaced here, once for every screen, instead of ending in an error 500.
 */
final class CleanInputText extends TransformsRequest
{
    #[Override]
    protected function transform($key, $value): mixed
    {
        return is_string($value) ? str_replace("\0", '', mb_scrub($value, 'UTF-8')) : $value;
    }
}
