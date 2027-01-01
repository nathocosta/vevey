<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Customers\Models\Customer;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Tests\Support\Shelf;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;

test('adding the same product twice adds up, and the header counts it', function (): void {
    $balloon = Shelf::product('Balão azul', ['Cor' => 'Azul']);

    post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => 2])->assertRedirect()->assertInertiaFlash('toast.tone', 'success');
    post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => 3]);

    get(route('site.cart.show'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('cart/show')
        ->where('store.cartCount', 5)
        ->where('cart.lines.0.quantity', 5)
        ->where('cart.totalCents', 5000)
        ->where('cart.canCheckOut', true));
});

test('the cart takes at most what is in stock and says so', function (): void {
    $balloon = Shelf::product('Balão azul', stock: 3);

    post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => 8])
        ->assertInertiaFlash('toast.tone', 'warning')
        ->assertInertiaFlash('toast.title', 'Só temos 3. É o que está na sacola.');
    expect(resolve(Cart::class)->quantity($balloon->id))->toBe(3);

    patch(route('site.cart.items.update', $balloon->id), ['quantity' => 9])->assertInertiaFlash('toast.tone', 'warning');
    expect(resolve(Cart::class)->quantity($balloon->id))->toBe(3);
});

test('what is sold out, out of sale or unknown does not enter the cart', function (Closure $productId): void {
    post(route('site.cart.items.store'), ['product_id' => $productId(), 'quantity' => 1])->assertInertiaFlash('toast.tone', 'danger');

    expect(resolve(Cart::class)->quantities())->toBe([]);
})->with([
    'sold out' => [fn (): string => Shelf::product('Balão', stock: 0)->id],
    'inactive' => [fn (): string => Shelf::product('Balão', fields: ['is_active' => false])->id],
    'unknown' => [fn (): string => (string) Str::uuid7()],
]);

test('a quantity is a whole number from one', function (mixed $quantity): void {
    $balloon = Shelf::product('Balão');

    from(route('site.home'))->post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => $quantity])->assertSessionHasErrors('quantity');
})->with([0, -1, 1.5, 'muitos', null]);

test('changing and removing a line', function (): void {
    $balloon = Shelf::product('Balão');
    post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => 5]);

    patch(route('site.cart.items.update', $balloon->id), ['quantity' => 2])->assertRedirect();
    expect(resolve(Cart::class)->quantity($balloon->id))->toBe(2);

    delete(route('site.cart.items.destroy', $balloon->id))->assertRedirect();
    expect(resolve(Cart::class)->quantities())->toBe([]);

    patch(route('site.cart.items.update', $balloon->id), ['quantity' => 2])->assertRedirect()->assertInertiaFlash('toast.title', 'Não achamos esta página');
    expect(resolve(Cart::class)->quantities())->toBe([]);
});

test('what left the catalog after being chosen stays visible, out of the total, and holds the checkout', function (): void {
    $balloon = Shelf::product('Balão');
    $cake = Shelf::product('Bolo');
    post(route('site.cart.items.store'), ['product_id' => $balloon->id, 'quantity' => 1]);
    post(route('site.cart.items.store'), ['product_id' => $cake->id, 'quantity' => 1]);
    $cake->delete();

    get(route('site.cart.show'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('cart.lines.1.isForSale', false)
        ->where('cart.totalCents', 1000)
        ->where('cart.canCheckOut', false));
    actingAs(Customer::factory()->create(), 'customers');
    get(route('site.checkout.create'))->assertRedirect(route('site.cart.show'));
});

test('adding again never passes what one order takes', function (): void {
    $product = Shelf::product('Prato', stock: PlaceOrder::MAX_QUANTITY + 50);

    post(route('site.cart.items.store'), ['product_id' => $product->id, 'quantity' => PlaceOrder::MAX_QUANTITY]);
    post(route('site.cart.items.store'), ['product_id' => $product->id, 'quantity' => 10]);

    expect(resolve(Cart::class)->quantity($product->id))->toBe(PlaceOrder::MAX_QUANTITY);
});
