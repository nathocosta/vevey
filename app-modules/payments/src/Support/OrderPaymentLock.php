<?php

declare(strict_types=1);

namespace Vevey\Payments\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;

/**
 * One payment decision per order at a time: opening a charge or recording a counter payment runs under this lock, after
 * checking the order was never paid, so a double click or two attendants never charge an order twice. An order refunded in
 * full is over too (decided 2026-12-31): buying again is another order. Needs a cache
 * shared by every server, as the scheduler's `onOneServer` already does.
 */
final class OrderPaymentLock
{
    private const int SECONDS = 30;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     *
     * @throws OrderAlreadyPaid when the order was already paid, even if refunded since
     */
    public static function whileUnpaid(string $orderId, Closure $callback): mixed
    {
        return Cache::lock("payments:order:{$orderId}", self::SECONDS)->block(self::SECONDS, function () use ($orderId, $callback): mixed {
            throw_if(Payment::query()->where('order_id', $orderId)->everPaid()->exists(), OrderAlreadyPaid::class, $orderId);

            return $callback();
        });
    }
}
