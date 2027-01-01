<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Actions\FulfillReservation;
use Vevey\Inventory\Actions\ReleaseReservation;
use Vevey\Inventory\Exceptions\ReservationExpired;
use Vevey\Inventory\Exceptions\ReservationNotFound;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Enums\OrderStatusKind;
use Vevey\Orders\Events\OrderPaidWithoutStock;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * The only place the payment status of an order changes (ADR 4): it is worked out from the order's charges as they stand
 * now, so running again, late or out of order gives the same answer. The first time the order is paid its stock leaves;
 * when the reservation had already expired it does not, and the owner is told to decide (ADR 2). An unpaid charge does
 * not release the reservation, which ends by itself 10 minutes after the Pix, when the order is cancelled
 * (CancelUnpaidOrder). An order paid after that stays cancelled and takes no stock, and the owner is told.
 */
final readonly class SyncOrderPayment
{
    public function __construct(
        private FindOrderCharges $charges,
        private FulfillReservation $fulfill,
        private ReleaseReservation $release,
        private PublishToOutbox $outbox,
    ) {}

    public function handle(string $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            // The charges are read under the order's lock, so two events at once never decide from different pictures.
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            $charges = $this->charges->handle($orderId);
            $from = $order->payment_status;
            $order->payment_status = OrderPaymentStatus::fromCharges(array_map(fn (ChargeData $charge): PaymentStatus => $charge->status, $charges));

            if ($order->paid_at === null && $order->payment_status->holdsMoney()) {
                $order->paid_at = $this->firstPaidAt($charges);
                $this->takeStock($order);
            } elseif ($order->paid_at === null && $order->payment_status->isRefunded()) {
                // Paid and given back before this ran: nothing will be delivered.
                $this->release->handle($orderId);
            }

            $order->save();

            if ($order->payment_status !== $from) {
                $order->recordStatus(OrderStatusKind::Payment, $from->value, $order->payment_status->value, null);
            }
        });
    }

    private function takeStock(Order $order): void
    {
        try {
            $this->fulfill->handle($order->id);
            $order->stock_taken_at = now();
        } catch (ReservationExpired|ReservationNotFound) {
            $this->outbox->handle(new OrderPaidWithoutStock($order->id));
        }
    }

    /**
     * @param  list<ChargeData>  $charges
     */
    private function firstPaidAt(array $charges): Carbon
    {
        $times = array_filter(array_map(fn (ChargeData $charge): ?CarbonImmutable => $charge->status->isRefundable() ? $charge->paidAt : null, $charges));

        return Date::instance($times === [] ? now() : min($times));
    }
}
