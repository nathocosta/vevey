<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Support;

use Vevey\Orders\Models\Order;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Models\Payment;

/**
 * The shop holds the money of more than one charge of the order, so one of them has to be refunded (ADR 1).
 */
final class PaidTwice
{
    public static function isTrueFor(Order $order): bool
    {
        return Payment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [PaymentStatus::Paid, PaymentStatus::PartiallyRefunded])
            ->count() > 1;
    }
}
