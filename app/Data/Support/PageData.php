<?php

declare(strict_types=1);

namespace App\Data\Support;

use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\LaravelData\Data;

/**
 * One page of a table, with the rows already turned into the output class of the screen.
 */
final class PageData extends Data
{
    /**
     * @param  array<int, Data>  $rows
     */
    public function __construct(
        public array $rows,
        public int $currentPage,
        public int $lastPage,
        public int $perPage,
        public int $total,
        public int $from,
        public int $to,
    ) {}

    /**
     * @template TModel
     *
     * @param  LengthAwarePaginator<int, TModel>  $paginator
     * @param  Closure(TModel): Data  $toRow
     */
    public static function of(LengthAwarePaginator $paginator, Closure $toRow): self
    {
        return new self(
            rows: array_values(array_map($toRow, $paginator->items())),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
            perPage: $paginator->perPage(),
            total: $paginator->total(),
            from: $paginator->firstItem() ?? 0,
            to: $paginator->lastItem() ?? 0,
        );
    }
}
