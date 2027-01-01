<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Models\Customer;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Tests\Support\Orders;
use Vevey\PanelSite\Features\Account\Orders\Enums\OrderSituation;
use Vevey\PanelSite\Tests\Support\Rows;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

test('a customer sees only the orders of their account', function (): void {
    $maria = Customer::factory()->create();
    $mine = Order::factory()->create(['customer_id' => $maria->id]);
    $other = Order::factory()->create(['customer_id' => Customer::factory()->create()->id]);
    $guest = Order::factory()->create(['customer_id' => null]);
    actingAs($maria, 'customers');

    get(route('site.orders.index'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('orders/index')->where('page.rows', Rows::have('id', [$mine->id])));
    get(route('site.orders.show', $mine))->assertOk();
    get(route('site.orders.show', $other))->assertNotFound();
    get(route('site.orders.show', $guest))->assertNotFound();
});

test('a visitor signs in first and comes back to the order, and learns nothing about which orders exist', function (): void {
    $maria = Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    $order = Order::factory()->create(['customer_id' => $maria->id]);

    get(route('site.orders.index'))->assertRedirect(route('site.login.create'));
    get(route('site.orders.show', (string) Str::uuid7()))->assertRedirect(route('site.login.create'));
    get(route('site.orders.show', $order))->assertRedirect(route('site.login.create'));

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.orders.show', $order));
});

test('the order waiting for payment shows the Pix until its time is over', function (): void {
    $maria = Customer::factory()->create();
    $placed = Orders::site(customer: $maria);
    actingAs($maria, 'customers');

    get(route('site.orders.show', $placed->order->id))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('orders/show')
        ->where('order.situation.value', 'awaiting_payment')
        ->where('order.pix.code', $placed->charge->pixCode)
        ->where('order.steps', []));

    travel(31)->minutes();

    get(route('site.orders.show', $placed->order->id))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.situation.value', 'payment_late')->where('order.pix', null)->where('order.mayStillBePaid', true));
});

test('the paid order shows the steps of a pickup', function (): void {
    $maria = Customer::factory()->create();
    $order = Orders::paid($maria);
    actingAs($maria, 'customers');

    get(route('site.orders.show', $order))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('order.situation.value', 'received')
        ->where('order.paymentMethod', 'Pix')
        ->where('order.steps', Rows::have('label', ['Pagamento confirmado', 'Em separação', 'Pronto para retirar', 'Retirado']))
        ->where('order.steps', Rows::have('isCurrent', [true, false, false, false])));
});

test('a customer cancels an order while it is not paid', function (): void {
    $maria = Customer::factory()->create();
    $placed = Orders::site(customer: $maria);
    actingAs($maria, 'customers');
    $address = route('site.orders.show', $placed->order->id);

    get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.canCancel', true)->where('order.onlyShopCancels', false));
    delete(route('site.orders.destroy', $placed->order->id))->assertRedirect($address);

    get($address)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.situation.value', 'cancelled')->where('order.mayStillBePaid', false)->where('order.canCancel', false)->where('order.pix', null));
});

test('a paid order is not cancelled here, and the page says who does it', function (): void {
    $maria = Customer::factory()->create();
    $order = Orders::paid($maria);
    actingAs($maria, 'customers');

    delete(route('site.orders.destroy', $order))->assertRedirect(route('site.orders.show', $order));

    expect($order->fresh()?->cancelled_at)->toBeNull();
    get(route('site.orders.show', $order))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.canCancel', false)->where('order.onlyShopCancels', true));
});

test('a line opens its product only while the store sells it', function (): void {
    $maria = Customer::factory()->create();
    $order = Orders::site(customer: $maria)->order->id;
    $product = Product::query()->sole();
    $product->update(['is_active' => true]);
    actingAs($maria, 'customers');

    get(route('site.orders.show', $order))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.items.0.slug', $product->slug));
    $product->update(['is_active' => false]);
    get(route('site.orders.show', $order))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('order.items.0.slug', null));
});

test('nobody cancels the order of someone else', function (): void {
    $placed = Orders::site();

    delete(route('site.orders.destroy', $placed->order->id))->assertRedirect(route('site.login.create'));
    actingAs(Customer::factory()->create(), 'customers');
    delete(route('site.orders.destroy', $placed->order->id))->assertStatus(303);

    expect(Orders::find($placed->order->id)->cancelled_at)->toBeNull();
});

test('the payment and the delivery become one situation', function (array $fields, OrderSituation $situation): void {
    $order = Order::factory()->make(['created_at' => now(), 'stock_taken_at' => now(), 'cancelled_at' => null, 'delivery_method' => DeliveryMethod::Pickup, 'payment_status' => OrderPaymentStatus::Paid, 'fulfillment_status' => FulfillmentStatus::Pending, ...$fields]);

    expect(OrderSituation::of($order))->toBe($situation);
})->with([
    'refused' => [['payment_status' => OrderPaymentStatus::Failed], OrderSituation::PaymentRefused],
    'expired' => [['payment_status' => OrderPaymentStatus::Expired], OrderSituation::PaymentLate],
    'refunded, even if already delivered' => [['payment_status' => OrderPaymentStatus::Refunded, 'fulfillment_status' => FulfillmentStatus::Delivered], OrderSituation::Refunded],
    'cancelled without payment' => [fn (): array => ['payment_status' => OrderPaymentStatus::Expired, 'fulfillment_status' => FulfillmentStatus::Cancelled, 'cancelled_at' => now(), 'stock_taken_at' => null], OrderSituation::Cancelled],
    'paid after cancelled' => [fn (): array => ['cancelled_at' => now()], OrderSituation::UnderReview],
    'paid without stock' => [['stock_taken_at' => null], OrderSituation::UnderReview],
    'preparing' => [['fulfillment_status' => FulfillmentStatus::Preparing], OrderSituation::Preparing],
    'ready at the shop' => [['fulfillment_status' => FulfillmentStatus::Ready], OrderSituation::ReadyForPickup],
    'ready to go' => [['fulfillment_status' => FulfillmentStatus::Ready, 'delivery_method' => DeliveryMethod::Delivery], OrderSituation::ReadyToShip],
    'on its way' => [['fulfillment_status' => FulfillmentStatus::Shipped, 'delivery_method' => DeliveryMethod::Delivery], OrderSituation::Shipped],
    'picked up' => [['fulfillment_status' => FulfillmentStatus::Delivered], OrderSituation::PickedUp],
    'delivered' => [['fulfillment_status' => FulfillmentStatus::Delivered, 'delivery_method' => DeliveryMethod::Delivery], OrderSituation::Delivered],
    'partly refunded goes on' => [['payment_status' => OrderPaymentStatus::PartiallyRefunded], OrderSituation::Received],
]);
