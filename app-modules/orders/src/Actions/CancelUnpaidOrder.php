<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\Actions\SyncPaymentWithProvider;
use Vevey\Payments\DTOs\ChargeData;

/**
 * Cancels an order whose Pix expired unpaid (ADR 4, decided 2027-01-01), once the 10 minutes left for the provider's late
 * notice are over too. The provider is asked one last time first, because that notice may have been lost; an order it says
 * was paid is not cancelled. With no answer the order is cancelled all the same: a payment that shows up later reaches the
 * owner (SyncOrderPayment). An order whose charge was never created, because the provider failed or there is none, ends the
 * same way: after this time PlaceOrder creates no charge for it. Running again changes nothing. Orders with a card charge,
 * which has no expiry, are left alone.
 */
final readonly class CancelUnpaidOrder
{
    public function __construct(
        private FindOrderCharges $charges,
        private SyncPaymentWithProvider $sync,
        private ReleaseReservation $release,
    ) {}

    /**
     * @return bool whether the order was cancelled now
     */
    public function handle(string $orderId): bool
    {
        if (! $this->canExpire($this->charges->handle($orderId))) {
            return false;
        }

        // Outside the transaction: a slow provider never holds the order.
        $this->askProvider($orderId);

        return DB::transaction(function () use ($orderId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            $charges = $this->charges->handle($orderId);

            if (! $order->isPastTimeToPay() || ! $this->canExpire($charges)) {
                return false;
            }

            $order->cancel($charges === [] ? 'Prazo para pagar encerrado, sem cobrança criada' : 'Pix vencido sem pagamento');
            $this->release->handle($orderId);

            return true;
        });
    }

    private function askProvider(string $orderId): void
    {
        foreach ($this->charges->handle($orderId) as $charge) {
            if (! $charge->status->isPending()) {
                continue;
            }

            try {
                $this->sync->handle($charge->paymentId);
            } catch (Throwable $throwable) {
                Log::warning('The provider did not say how an expired Pix stands; its order is cancelled.', ['order_id' => $orderId, 'payment_id' => $charge->paymentId, 'error' => $throwable->getMessage()]);
            }
        }
    }

    /**
     * No charge at all, or only Pix nobody paid.
     *
     * @param  list<ChargeData>  $charges
     */
    private function canExpire(array $charges): bool
    {
        return array_all($charges, fn (ChargeData $charge): bool => $charge->method->isPix() && ! $charge->status->wasPaid());
    }
}
