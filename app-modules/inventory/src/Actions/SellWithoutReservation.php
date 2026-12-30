<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\SellStockData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockLedger;

/**
 * A counter (POS) sale: the order is paid on the spot, so stock leaves straight away. It may take the balance below zero
 * (ADR 5): the product is on the shelf even when the system says otherwise. Recording the same order twice sells once.
 * An order that had reserved (site or WhatsApp, paid at the counter) gets its reservations closed in the same step:
 * fulfilled for the products sold, released for the ones the customer did not take (decided 2026-12-20). The
 * quantities are the final ones: the ledger keeps one sale line per product per order.
 */
final readonly class SellWithoutReservation
{
    public function __construct(private StockLedger $ledger) {}

    /**
     * @throws InvalidArgumentException when there are no items, a quantity is not positive or the order does not exist
     */
    public function handle(SellStockData $data): void
    {
        $quantities = $this->ledger->quantitiesByProduct($data->items);
        $this->ledger->assertReferenceExists(StockLedger::ORDER_REFERENCE, $data->orderId);

        DB::transaction(function () use ($data, $quantities): void {
            $this->ledger->lockOrder($data->orderId);
            $reservations = StockReservation::query()->active()->where('order_id', $data->orderId)->get();
            $levels = $this->ledger->lock([
                ...array_keys($quantities),
                ...$reservations->map(fn (StockReservation $reservation): string => $reservation->product_id)->all(),
            ]);

            if ($reservations->isNotEmpty()) {
                $reservations->toQuery()->active()->get()->each(fn (StockReservation $reservation) => $this->ledger->resolve(
                    $reservation,
                    isset($quantities[$reservation->product_id]) ? StockReservationStatus::Fulfilled : StockReservationStatus::Released,
                ));
            }

            foreach ($quantities as $productId => $quantity) {
                $this->ledger->record($levels[$productId], -$quantity, StockMovementReason::Sale, StockLedger::ORDER_REFERENCE, $data->orderId, $data->userId);
            }
        });
    }
}
