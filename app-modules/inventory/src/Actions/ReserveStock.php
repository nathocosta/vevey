<?php

declare(strict_types=1);

namespace Vevey\Inventory\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\ReserveStockData;
use Vevey\Inventory\DTOs\StockShortageData;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Inventory\Exceptions\OrderAlreadyReserved;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\Inventory\Support\StockLedger;

/**
 * Holds stock for a site or WhatsApp order until it is paid (ADR 2). The expiry is converted to the app's time zone
 * first, because Laravel writes dates without their offset. Never beyond what is available (ADR 5): if one
 * product is short, nothing is reserved. Availability comes from StockAvailability, read under the product's lock.
 * Expired reservations of these products and of the order are marked released first, so the order can reserve again.
 * What the order holds or already paid for (active and fulfilled lines) is compared with the cart: the same cart is a
 * retry and changes nothing, also after payment; a different cart is refused.
 */
final readonly class ReserveStock
{
    public function __construct(
        private StockLedger $ledger,
        private StockAvailability $availability,
    ) {}

    /**
     * @throws InsufficientStock when a product has less available than asked
     * @throws OrderAlreadyReserved when the order already holds stock for a different cart
     * @throws InvalidArgumentException when there are no items, a quantity is not positive or the expiry is not in the future
     */
    public function handle(ReserveStockData $data): void
    {
        $quantities = $this->ledger->quantitiesByProduct($data->items);
        throw_unless($data->expiresAt->isFuture(), InvalidArgumentException::class, 'A reservation must expire in the future.');
        $expiresAt = $data->expiresAt->setTimezone(date_default_timezone_get());

        DB::transaction(function () use ($data, $quantities, $expiresAt): void {
            $this->ledger->lockOrder($data->orderId);
            $this->ledger->lock(array_keys($quantities));
            $this->ledger->releaseExpired(productIds: array_keys($quantities));
            $this->ledger->releaseExpired(orderId: $data->orderId);

            $held = StockReservation::query()
                ->where('order_id', $data->orderId)
                ->whereIn('status', [StockReservationStatus::Active, StockReservationStatus::Fulfilled])
                ->get()
                ->mapWithKeys(fn (StockReservation $reservation): array => [$reservation->product_id => $reservation->qty])
                ->sortKeys(SORT_STRING)
                ->all();

            if ($held !== []) {
                throw_if($held !== $quantities, OrderAlreadyReserved::class, $data->orderId);

                return;
            }

            $availability = $this->availability->forProducts(array_keys($quantities));
            $shortages = [];
            foreach ($quantities as $productId => $quantity) {
                if ($quantity > $availability[$productId]->available) {
                    $shortages[] = new StockShortageData($productId, $quantity, max(0, $availability[$productId]->available));
                }
            }

            throw_if($shortages !== [], InsufficientStock::class, $shortages);

            foreach ($quantities as $productId => $quantity) {
                StockReservation::query()->create([
                    'order_id' => $data->orderId,
                    'product_id' => $productId,
                    'qty' => $quantity,
                    'status' => StockReservationStatus::Active,
                    'expires_at' => $expiresAt,
                ]);
            }
        });
    }
}
