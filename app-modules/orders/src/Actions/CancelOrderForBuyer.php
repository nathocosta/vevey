<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Orders\Exceptions\CancellationRefused;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\DTOs\ChargeData;

/**
 * The buyer gives up an order they have not paid (ADR 4). The open charges are cancelled at the provider first, and its
 * answer decides: an order paid in the meantime is not cancelled. With no answer the order is cancelled all the same, as
 * in CancelUnpaidOrder: a payment that shows up later reaches the owner. Cancelling again changes nothing. Whether the
 * order belongs to who asks is checked by the caller. Never call this inside a transaction: it talks to the provider.
 */
final readonly class CancelOrderForBuyer
{
    public function __construct(
        private FindOrderCharges $charges,
        private CancelCharge $cancelCharge,
        private ReleaseReservation $release,
    ) {}

    /**
     * @throws CancellationRefused when the order was paid, even if refunded since
     */
    public function handle(string $orderId): void
    {
        $order = Order::query()->findOrFail($orderId);

        if ($order->cancelled_at !== null) {
            return;
        }

        throw_unless($order->canBeCancelledByBuyer(), CancellationRefused::class, $orderId);
        $this->cancelCharges($orderId);

        DB::transaction(function () use ($orderId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if ($order->cancelled_at !== null) {
                return;
            }

            $wasPaid = array_any($this->charges->handle($orderId), fn (ChargeData $charge): bool => $charge->status->wasPaid());
            throw_if($wasPaid || ! $order->canBeCancelledByBuyer(), CancellationRefused::class, $orderId);

            $order->cancel('Cancelado pelo cliente');
            $this->release->handle($orderId);
        });
    }

    private function cancelCharges(string $orderId): void
    {
        foreach ($this->charges->handle($orderId) as $charge) {
            try {
                $this->cancelCharge->handle($charge->paymentId);
            } catch (Throwable $throwable) {
                Log::warning('A charge was not cancelled at the provider; its order is cancelled.', ['order_id' => $orderId, 'payment_id' => $charge->paymentId, 'error' => $throwable->getMessage()]);
            }
        }
    }
}
