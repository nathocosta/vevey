<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Exceptions\ReservationExpired;
use Vevey\Inventory\Exceptions\ReservationNotFound;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockLedger;

/**
 * The payment was confirmed: the order's reservations become sales in the ledger, referencing the order (ADR 2,
 * stock leaves on the confirmed payment). Confirming twice sells once. A reservation that expired is not sold: the order
 * stays paid and the owner decides (ADR 2, decided 2026-12-31), which is up to the caller.
 */
final readonly class FulfillReservation
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @throws ReservationNotFound when the order never reserved stock
     * @throws ReservationExpired when the order's reservation expired before the payment
     */
    public function handle(string $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $this->ledger->lockOrder($orderId);
            $reservations = StockReservation::query()->where('order_id', $orderId)->get();
            throw_if($reservations->isEmpty(), ReservationNotFound::class, $orderId);

            $levels = $this->ledger->lock($reservations->map(fn (StockReservation $reservation): string => $reservation->product_id)->all());
            $reservations = $reservations->toQuery()->get();
            $active = $reservations->filter(fn (StockReservation $reservation): bool => $reservation->status->isActive());

            if ($active->isEmpty()) {
                throw_unless($reservations->contains(fn (StockReservation $reservation): bool => $reservation->status->isFulfilled()), ReservationExpired::class, $orderId);

                return;
            }

            throw_if($active->contains(fn (StockReservation $reservation): bool => $reservation->isExpired()), ReservationExpired::class, $orderId);

            foreach ($active as $reservation) {
                $level = $levels[$reservation->product_id];
                $this->ledger->resolve($reservation, StockReservationStatus::Fulfilled);
                $this->ledger->record($level, -$reservation->qty, StockMovementReason::Sale, StockLedger::ORDER_REFERENCE, $orderId, null);
            }
        });
    }
}
