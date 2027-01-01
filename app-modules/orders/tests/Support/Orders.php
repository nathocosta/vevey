<?php

declare(strict_types=1);

namespace Vevey\Orders\Tests\Support;

use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Models\Customer;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\DTOs\BuyerData;
use Vevey\Orders\DTOs\PlacedOrderData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\PlaceOrderItemData;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Models\Order;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Tests\Support\Charges;

/**
 * Orders placed and paid the way they are in production: PlaceOrder, the provider's webhook and the outbox.
 */
final class Orders
{
    /**
     * A site pickup order of 2 units of a product with 10 in stock, waiting for its Pix.
     */
    public static function site(PaymentMethod $method = PaymentMethod::Pix, ?Customer $customer = null): PlacedOrderData
    {
        $product = Product::factory()->create(['price_cents' => brl(1000), 'promo_price_cents' => null]);
        Stock::receive($product->id, 10);

        return resolve(PlaceOrder::class)->handle(new PlaceOrderData(
            orderId: (string) Str::uuid7(),
            channel: OrderChannel::Web,
            paymentMethod: $method,
            buyer: new BuyerData('Maria Souza', 'maria@example.com', customerId: ($customer ?? Customer::factory()->create())->id),
            items: [new PlaceOrderItemData($product->id, 2)],
            expectedTotal: brl(2000),
        ));
    }

    public static function pay(ChargeData $charge): void
    {
        Charges::gateway()->markAsPaid(Charges::providerId($charge));
        Charges::deliverWebhook($charge);
    }

    public static function paid(?Customer $customer = null): Order
    {
        $placed = self::site(customer: $customer);
        self::pay($placed->charge);

        return self::find($placed->order->id);
    }

    public static function find(string $orderId): Order
    {
        return Order::query()->with('items')->findOrFail($orderId);
    }

    public static function onHand(Order $order): int
    {
        return Stock::level($order->items->firstOrFail()->product_id)->on_hand;
    }
}
