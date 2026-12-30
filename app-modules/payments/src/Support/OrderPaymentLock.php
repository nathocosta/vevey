<?php

declare(strict_types=1);

namespace Vevey\Payments\Support;

use Closure;
use Illuminate\Support\Facades\Cache;
use Vevey\Payments\Exceptions\OrderAlreadyPaid;
use Vevey\Payments\Models\Payment;

/**
 * One payment decision per order at a time: opening a charge or recording a counter payment runs under this lock, after
 * checking the order is not paid yet, so a double click or two attendants never charge an order twice. Needs a cache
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
     * @throws OrderAlreadyPaid when the order already has a paid payment
     */
    public static function whileUnpaid(string $orderId, Closure $callback): mixed
    {
        return Cache::lock("payments:order:{$orderId}", self::SECONDS)->block(self::SECONDS, function () use ($orderId, $callback): mixed {
            throw_if(Payment::query()->where('order_id', $orderId)->paid()->exists(), OrderAlreadyPaid::class, $orderId);

            return $callback();
        });
    }
}
