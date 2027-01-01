<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Models\Payment;

/**
 * Every charge of an order as it stands now, oldest first (ADR 4): what the order is worth paid is read from here, never
 * from an event, which may be repeated or late.
 */
final class FindOrderCharges
{
    /**
     * @return list<ChargeData>
     */
    public function handle(string $orderId): array
    {
        return array_values(Payment::query()
            ->where('order_id', $orderId)
            ->oldest()
            ->orderBy('id')
            ->get()
            ->map(ChargeData::fromModel(...))
            ->all());
    }
}
