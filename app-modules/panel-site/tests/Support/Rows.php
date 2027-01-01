<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Tests\Support;

use Closure;
use Illuminate\Support\Collection;

/**
 * Checks one column of a list of props: `->where('products', Rows::have('name', ['Balão', 'Bolo']))`.
 */
final class Rows
{
    /**
     * @param  list<mixed>  $expected
     */
    public static function have(string $column, array $expected): Closure
    {
        return static function (Collection $rows) use ($column, $expected): bool {
            expect($rows->pluck($column)->all())->toBe($expected);

            return true;
        };
    }
}
