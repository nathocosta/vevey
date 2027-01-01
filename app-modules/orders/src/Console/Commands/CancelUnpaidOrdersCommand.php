<?php

declare(strict_types=1);

namespace Vevey\Orders\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Vevey\Orders\Actions\CancelUnpaidOrder;
use Vevey\Orders\Models\Order;

/**
 * Every minute, cancels the orders whose Pix expired unpaid (CancelUnpaidOrder). An error in one order does not stop the
 * others; it is reported and tried again in the next run.
 */
final class CancelUnpaidOrdersCommand extends Command
{
    protected $signature = 'orders:cancel-unpaid';

    protected $description = 'Cancel the orders whose Pix expired without payment';

    public function handle(CancelUnpaidOrder $cancel): int
    {
        $cancelled = 0;

        Order::query()->pastTimeToPay()->select('id')->chunkById(50, function (Collection $orders) use ($cancel, &$cancelled): void {
            foreach ($orders as $order) {
                $cancelled += (int) rescue(fn (): bool => $cancel->handle($order->id), false);
            }
        });

        $this->info("{$cancelled} pedido(s) cancelado(s).");

        return self::SUCCESS;
    }
}
