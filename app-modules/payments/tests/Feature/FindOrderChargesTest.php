<?php

declare(strict_types=1);

use Vevey\Orders\Models\Order;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Tests\Support\Charges;

use function Pest\Laravel\travel;

test('the charges of an order come oldest first, as they stand now, without those of other orders', function (): void {
    $order = Order::factory()->create()->id;
    $pix = Charges::pix($order, brl(1250));
    travel(1)->minutes();
    $card = Charges::card($order, brl(1250));
    Charges::atTheCounter(Order::factory()->create()->id, brl(900));
    Charges::gateway()->markAsPaid(Charges::providerId($card));
    Charges::deliverWebhook($card);

    $charges = resolve(FindOrderCharges::class)->handle($order);

    expect(array_map(fn (ChargeData $charge): array => [$charge->paymentId, $charge->status->value], $charges))
        ->toBe([[$pix->paymentId, 'cancelled'], [$card->paymentId, 'paid']]);
});
