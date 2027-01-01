<?php

declare(strict_types=1);

use App\Models\User;
use Vevey\Orders\Actions\MoveOrderFulfillment;
use Vevey\Orders\Actions\SyncOrderPayment;
use Vevey\Orders\Actions\TakeStockOfPaidOrder;
use Vevey\Orders\DTOs\OrderData;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Exceptions\FulfillmentStepRefused;
use Vevey\Orders\Exceptions\StockDecisionRefused;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\Orders\Tests\Support\Orders;

use function Pest\Laravel\travel;

function step(Order $order, FulfillmentStatus $to, ?string $userId = null, ?string $trackingCode = null): OrderData
{
    return resolve(MoveOrderFulfillment::class)->handle($order->id, $to, $userId, $trackingCode);
}

test('a delivery goes from paid to delivered, each step with who took it', function (): void {
    $order = Order::factory()->paid()->delivery()->create(['stock_taken_at' => now()]);
    $joana = User::factory()->create();

    foreach ([FulfillmentStatus::Preparing, FulfillmentStatus::Ready, FulfillmentStatus::Shipped, FulfillmentStatus::Delivered] as $status) {
        step($order, $status, $joana->id, 'BR123');
    }

    $order->refresh();
    expect($order->fulfillment_status->isDelivered())->toBeTrue()
        ->and($order->tracking_code)->toBe('BR123')
        ->and($order->shipped_at)->not->toBeNull()
        ->and($order->delivered_at)->not->toBeNull()
        ->and(OrderStatusHistory::query()->where('user_id', $joana->id)->orderBy('id')->pluck('to_status')->all())->toBe(['preparing', 'ready', 'shipped', 'delivered']);
});

test('the same step twice, a double click, is taken once', function (): void {
    $order = Order::factory()->paid()->create(['stock_taken_at' => now()]);

    step($order, FulfillmentStatus::Preparing);
    step($order, FulfillmentStatus::Preparing);

    expect($order->refresh()->fulfillment_status->isPreparing())->toBeTrue()
        ->and(OrderStatusHistory::query()->count())->toBe(1);
});

test('a step the order cannot take is refused and changes nothing', function (array $attributes, FulfillmentStatus $to): void {
    $order = Order::factory()->create(['payment_status' => OrderPaymentStatus::Paid, 'stock_taken_at' => now(), ...$attributes]);

    expect(fn (): OrderData => step($order, $to))->toThrow(FulfillmentStepRefused::class);
    expect(OrderStatusHistory::query()->count())->toBe(0);
})->with([
    'skipping one' => [[], FulfillmentStatus::Ready],
    'going back' => [['fulfillment_status' => FulfillmentStatus::Ready], FulfillmentStatus::Preparing],
    'sending a pickup' => [['fulfillment_status' => FulfillmentStatus::Ready], FulfillmentStatus::Shipped],
    'cancelling, still undecided' => [[], FulfillmentStatus::Cancelled],
    'not paid' => [['payment_status' => OrderPaymentStatus::Pending], FulfillmentStatus::Preparing],
    'refunded in full' => [['payment_status' => OrderPaymentStatus::Refunded], FulfillmentStatus::Preparing],
    'paid without its stock' => [['stock_taken_at' => null], FulfillmentStatus::Preparing],
]);

test('what is on its way can be marked delivered even if refunded meanwhile', function (): void {
    $order = Order::factory()->delivery()->create(['payment_status' => OrderPaymentStatus::Refunded, 'fulfillment_status' => FulfillmentStatus::Shipped]);

    expect(step($order, FulfillmentStatus::Delivered)->fulfillmentStatus->isDelivered())->toBeTrue();
});

test('delivering an order paid without its stock takes the stock once and lets it be prepared', function (): void {
    $placed = Orders::site();
    travel(41)->minutes();
    Orders::pay($placed->charge);
    $owner = User::factory()->create();

    resolve(TakeStockOfPaidOrder::class)->handle($placed->order->id, $owner->id);
    resolve(SyncOrderPayment::class)->handle($placed->order->id);

    $order = Orders::find($placed->order->id);
    expect(Orders::onHand($order))->toBe(8)
        ->and($order->nextFulfillmentStatus())->toBe(FulfillmentStatus::Preparing)
        ->and(fn () => resolve(TakeStockOfPaidOrder::class)->handle($order->id, $owner->id))->toThrow(StockDecisionRefused::class);
    expect(Orders::onHand($order))->toBe(8);
});
