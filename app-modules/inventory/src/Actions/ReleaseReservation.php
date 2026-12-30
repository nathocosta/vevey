<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockLedger;

/**
 * The order was cancelled or its payment expired: its active reservations stop holding stock (ADR 2). Nothing goes to
 * the ledger. A reservation already turned into a sale stays as it is; releasing twice changes nothing. Takes the
 * products' lock so a cancellation and a payment of the same order never interleave.
 */
final readonly class ReleaseReservation
{
    public function __construct(private StockLedger $ledger) {}

    public function handle(string $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $this->ledger->lockOrder($orderId);
            $reservations = StockReservation::query()->active()->where('order_id', $orderId)->get();

            if ($reservations->isEmpty()) {
                return;
            }

            $this->ledger->lock($reservations->map(fn (StockReservation $reservation): string => $reservation->product_id)->all());

            $reservations->toQuery()
                ->active()
                ->get()
                ->each(fn (StockReservation $reservation) => $this->ledger->resolve($reservation, StockReservationStatus::Released));
        });
    }
}
