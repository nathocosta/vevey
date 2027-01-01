<?php

declare(strict_types=1);

namespace Vevey\Orders\Support;

use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * The number people read, `VV-2026-000123` (ADR 4). The year's counter row stays locked until the order commits, so two orders
 * never get the same number and one rolled back leaves no gap.
 */
final class OrderNumbers
{
    private const string TABLE = 'order_number_counters';

    /**
     * @throws LogicException outside a transaction, where the number would be used up by an order that failed
     */
    public function next(): string
    {
        throw_if(DB::transactionLevel() === 0, LogicException::class, 'An order number must be taken inside the transaction of its order.');

        $year = now()->year;
        DB::table(self::TABLE)->insertOrIgnore(['year' => $year, 'last_number' => 0]);
        DB::table(self::TABLE)->where('year', $year)->increment('last_number');
        $number = DB::table(self::TABLE)->where('year', $year)->value('last_number');

        return sprintf('VV-%d-%06d', $year, $number);
    }
}
