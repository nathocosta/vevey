<?php

declare(strict_types=1);

namespace App\Support;

/**
 * How every table reads its state from the URL: `filter[...]`, `sort`, `page` and `per_page`. Anything odd typed there
 * falls back to the default instead of failing.
 */
final class TableQuery
{
    public const array PER_PAGE = [10, 25, 50, 100];

    public const int DEFAULT_PER_PAGE = 25;

    /**
     * @param  array<array-key, mixed>  $query
     */
    public static function perPage(array $query): int
    {
        $perPage = filter_var($query['per_page'] ?? null, FILTER_VALIDATE_INT);

        return in_array($perPage, self::PER_PAGE, true) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * @param  array<array-key, mixed>  $query
     */
    public static function page(array $query): int
    {
        $page = filter_var($query['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1_000_000]]);

        return $page === false ? 1 : $page;
    }

    /**
     * The query builder splits a value with commas into a list; a search is always one text.
     */
    public static function text(mixed $value): string
    {
        $parts = array_filter(is_array($value) ? $value : [$value], is_scalar(...));

        return mb_trim(implode(',', array_map(strval(...), $parts)));
    }
}
