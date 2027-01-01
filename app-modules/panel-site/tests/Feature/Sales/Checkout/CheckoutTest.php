<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Product;
use Vevey\Customers\Models\Customer;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Tests\Support\Shelf;
use Vevey\Payments\Models\Payment;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function siteCheckout(array $fields = []): array
{
    return [
        'order_id' => (string) Str::uuid7(),
        'expected_total_cents' => 2000,
        'name' => 'Maria Souza',
        'phone' => '(11) 91234-5678',
        'email' => '',
        ...$fields,
    ];
}

function cartWith(int $quantity = 2): Product
{
    actingAs(Customer::factory()->create(['name' => 'Maria Souza']), 'customers');
    $product = Shelf::product('Balão azul');
    resolve(Cart::class)->put($product->id, $quantity);

    return $product;
}

test('a customer places a pickup order, which holds the stock and empties the cart', function (): void {
    $product = cartWith();
    $data = siteCheckout();

    get(route('site.checkout.create'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('checkout/create')->where('cart.totalCents', 2000)->where('buyer.name', 'Maria Souza'));
    post(route('site.checkout.store'), $data)->assertRedirect(route('site.orders.show', $data['order_id']));

    $order = Order::query()->sole();
    expect($order->id)->toBe($data['order_id'])
        ->and($order->channel->isWeb())->toBeTrue()
        ->and($order->delivery_method->isPickup())->toBeTrue()
        ->and($order->customer_id)->toBe(Customer::query()->sole()->id)
        ->and($order->customer_phone)->toBe('+5511912345678')
        ->and(Stock::availability($product->id)->available)->toBe(8)
        ->and(resolve(Cart::class)->quantities())->toBe([]);
});

test('the same checkout sent twice places one order', function (): void {
    cartWith();
    $data = siteCheckout();

    post(route('site.checkout.store'), $data);
    post(route('site.checkout.store'), $data)->assertRedirect(route('site.orders.show', $data['order_id']));

    assertDatabaseCount('orders', 1);
});

test('a visitor signs in to buy and then goes on to the payment, with the cart as it was', function (): void {
    Customer::factory()->create(['email' => 'maria@example.com', 'password' => 'segredo-da-maria']);
    resolve(Cart::class)->put(Shelf::product('Balão azul')->id, 2);

    get(route('site.checkout.create'))->assertRedirect(route('site.login.create'));
    get(route('site.login.create'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('isBuying', true));

    post(route('site.login.store'), ['email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.checkout.create'));

    get(route('site.checkout.create'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('cart.totalCents', 2000));
});

test('a visitor who creates an account goes on to the payment', function (): void {
    resolve(Cart::class)->put(Shelf::product('Balão azul')->id, 2);
    get(route('site.checkout.create'));

    post(route('site.registration.store'), ['name' => 'Maria', 'email' => 'maria@example.com', 'password' => 'segredo-da-maria'])->assertRedirect(route('site.checkout.create'));
});

test('a visitor places no order, not even by sending the form', function (): void {
    resolve(Cart::class)->put(Shelf::product('Balão azul')->id, 2);

    post(route('site.checkout.store'), siteCheckout())->assertRedirect(route('site.login.create'));

    assertDatabaseCount('orders', 0);
    expect(resolve(Cart::class)->count())->toBe(2);
});

test('a price that changed asks to confirm again and keeps the cart', function (): void {
    $product = cartWith();
    $product->update(['price_cents' => brl(1500)]);

    from(route('site.checkout.create'))->post(route('site.checkout.store'), siteCheckout())
        ->assertRedirect(route('site.checkout.create'))
        ->assertSessionHasErrors(['total' => 'O preço de algum produto mudou. Confira o novo total e confirme de novo.']);

    assertDatabaseCount('orders', 0);
    expect(resolve(Cart::class)->count())->toBe(2);
});

test('what sold out or left the catalog meanwhile sends back to the cart', function (Closure $change): void {
    $change(cartWith());

    $data = siteCheckout();

    post(route('site.checkout.store'), $data)->assertRedirect(route('site.cart.show'))->assertInertiaFlash('toast.tone', 'warning');

    assertDatabaseMissing('orders', ['id' => $data['order_id']]);
    expect(resolve(Cart::class)->count())->toBe(2);
})->with([
    'sold out' => [fn (Product $product): null => Stock::sellAtTheCounter(Order::factory()->create()->id, $product->id, 9)],
    'out of sale' => [fn (Product $product): bool => $product->update(['is_active' => false])],
]);

test('the id of an order of someone else with other data opens nothing', function (): void {
    cartWith();
    $data = siteCheckout();
    post(route('site.checkout.store'), $data);
    actingAs(Customer::factory()->create(), 'customers');
    resolve(Cart::class)->put(Shelf::product('Bolo')->id, 1);

    post(route('site.checkout.store'), [...$data, 'name' => 'João', 'expected_total_cents' => 1000])->assertRedirect(route('site.orders.index'));
    get(route('site.orders.show', $data['order_id']))->assertNotFound();
});

test('the buyer needs a name and a phone with area code', function (array $fields, string $field, string $message): void {
    cartWith();

    post(route('site.checkout.store'), siteCheckout($fields))->assertSessionHasErrors([$field => $message]);

    assertDatabaseCount('orders', 0);
})->with([
    'no name' => [['name' => ''], 'name', fn (): string => __('validation.required', ['attribute' => 'name'])],
    'phone without area code' => [['phone' => '91234-5678'], 'phone', 'Digite o telefone com DDD, como (11) 91234-5678.'],
    'bad e-mail' => [['email' => 'maria@'], 'email', 'Digite um e-mail válido, como nome@exemplo.com.'],
]);

test('an empty cart has no checkout', function (): void {
    actingAs(Customer::factory()->create(), 'customers');

    get(route('site.checkout.create'))->assertRedirect(route('site.cart.show'));
    post(route('site.checkout.store'), siteCheckout())->assertRedirect(route('site.cart.show'));

    assertDatabaseCount('orders', 0);
});

test('the limit of orders is of each customer, not of the address they share', function (): void {
    foreach (range(1, 12) as $ignored) {
        actingAs(Customer::factory()->create(), 'customers');
        post(route('site.checkout.store'), siteCheckout())->assertRedirect(route('site.cart.show'));
    }

    foreach (range(1, 9) as $ignored) {
        post(route('site.checkout.store'), siteCheckout())->assertRedirect(route('site.cart.show'));
    }
    post(route('site.checkout.store'), siteCheckout())->assertStatus(303);
});

test('a checkout that stopped before the Pix gets it when sent again, in the same order', function (): void {
    $product = cartWith();
    $data = siteCheckout();
    post(route('site.checkout.store'), $data);
    // As the first try leaves it when it stops after saving the order: no charge, and the cart still full.
    Payment::query()->delete();
    resolve(Cart::class)->put($product->id, 2);

    post(route('site.checkout.store'), $data)->assertRedirect(route('site.orders.show', $data['order_id']));

    assertDatabaseCount('orders', 1);
    expect(Payment::query()->sole()->order_id)->toBe($data['order_id'])
        ->and(Stock::availability($product->id)->available)->toBe(8)
        ->and(resolve(Cart::class)->quantities())->toBe([]);
});

test('sent again too late, it opens the order, creates no Pix and keeps the cart', function (): void {
    $product = cartWith();
    $data = siteCheckout();
    post(route('site.checkout.store'), $data);
    Payment::query()->delete();
    resolve(Cart::class)->put($product->id, 2);

    travel(31)->minutes();
    post(route('site.checkout.store'), $data)->assertRedirect(route('site.orders.show', $data['order_id']));

    assertDatabaseCount('payments', 0);
    expect(resolve(Cart::class)->count())->toBe(2);
});
