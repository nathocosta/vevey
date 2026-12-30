<?php

declare(strict_types=1);

namespace Vevey\Inventory\Jobs;

use Vevey\Inventory\Support\StockLedger;

/**
 * Marks released the reservations past their expiry. Housekeeping only: an expired reservation stops counting the
 * moment it expires (StockAvailability), so nothing about availability depends on this running (ADR 2, decided
 * 2026-12-20). Scheduled every minute; if the scheduler stops, only the status of old rows lags.
 */
final class ReleaseExpiredReservations
{
    public function __construct(private readonly StockLedger $ledger) {}

    public function handle(): void
    {
        $this->ledger->releaseExpired();
    }
}
