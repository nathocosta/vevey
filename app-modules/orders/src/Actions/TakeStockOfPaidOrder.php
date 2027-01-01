<?php

declare(strict_types=1);

namespace Vevey\Orders\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Inventory\Actions\SellWithoutReservation;
use Vevey\Inventory\DTOs\SellStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Orders\Exceptions\StockDecisionRefused;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;

/**
 * The owner decided to deliver an order paid after its reservation expired (ADR 2): its units leave the stock now and it can
 * be prepared. The balance may go below zero, as at the counter (ADR 5), because a person looked at the shelf. The other
 * choice is refunding the payment. Whether the person may decide is checked by the caller.
 */
final readonly class TakeStockOfPaidOrder
{
    public function __construct(private SellWithoutReservation $sell) {}

    /**
     * @throws StockDecisionRefused when the order is not paid or its stock already left
     */
    public function handle(string $orderId, ?string $userId): void
    {
        DB::transaction(function () use ($orderId, $userId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);
            throw_unless($order->isWaitingForStockDecision(), StockDecisionRefused::class, $orderId);

            $this->sell->handle(new SellStockData(
                $orderId,
                array_values($order->items->map(fn (OrderItem $item): StockItemData => new StockItemData($item->product_id, $item->quantity))->all()),
                $userId,
            ));

            $order->stock_taken_at = now();
            $order->save();
        });
    }
}
