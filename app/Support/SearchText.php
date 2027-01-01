<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * What someone typed in a search box, as a LIKE pattern that finds it anywhere in the column.
 */
final class SearchText
{
    public static function pattern(string $text): string
    {
        return '%' . addcslashes($text, '%_\\') . '%';
    }

    /**
     * Without accents and in lower case, to compare in PHP.
     */
    public static function plain(string $text): string
    {
        return Str::lower(Str::ascii(mb_trim($text)));
    }
}
