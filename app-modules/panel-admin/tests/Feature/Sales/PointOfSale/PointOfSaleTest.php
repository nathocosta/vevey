<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function counterSale(Product $product, int $quantity = 2, array $fields = []): array
{
    return [
        'order_id' => (string) Str::uuid7(),
        'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
        'payment_method' => 'cash',
        'customer_name' => 'Cliente do balcão',
        'customer_phone' => '',
        ...$fields,
    ];
}

test('the attendant sells at the counter', function (): void {
    $ana = staffWithRole(Roles::Attendant);
    actingAs($ana);
    $vela = Product::factory()->create(['price_cents' => brl(1250), 'promo_price_cents' => null]);
    Stock::receive($vela->id, 10);
    $sale = counterSale($vela);

    get(route('admin.point-of-sale.create'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('walkInCustomer', 'Cliente do balcão')->has('paymentMethods.0'));
    post(route('admin.point-of-sale.store'), $sale)
        ->assertRedirect(route('admin.point-of-sale.create'))
        ->assertInertiaFlash('toast.href', route('admin.orders.show', $sale['order_id']));

    $order = Order::query()->sole();
    expect($order->id)->toBe($sale['order_id'])
        ->and($order->channel->isPos())->toBeTrue()
        ->and($order->seller_id)->toBe($ana->id)
        ->and($order->customer_name)->toBe('Cliente do balcão')
        ->and($order->total_cents->isEqualTo(brl(2500)))->toBeTrue()
        ->and($order->fulfillment_status->isDelivered())->toBeTrue()
        ->and(Stock::level($vela->id)->on_hand)->toBe(8);
});

test('logistics does not sell nor search for it', function (): void {
    actingAs(staffWithRole(Roles::Logistics));

    get(route('admin.point-of-sale.create'))->assertForbidden();
    getJson(route('admin.point-of-sale.products', ['search' => 'vela']))->assertForbidden();
});

test('a sale needs a product, a quantity and a payment method', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $vela = Product::factory()->create();

    post(route('admin.point-of-sale.store'), counterSale($vela, 0, ['payment_method' => '']))->assertSessionHasErrors(['items.0.quantity', 'payment_method']);
    post(route('admin.point-of-sale.store'), counterSale($vela, fields: ['items' => []]))->assertSessionHasErrors('items');
    post(route('admin.point-of-sale.store'), counterSale($vela, fields: ['order_id' => 'x']))->assertSessionHasErrors('order_id');

    assertDatabaseCount('orders', 0);
});

test('a product taken out of sale while the screen was open refuses the sale by its name', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $inactive = Product::factory()->create(['is_active' => false]);

    post(route('admin.point-of-sale.store'), counterSale($inactive))->assertSessionHasErrors('sale');

    assertDatabaseCount('orders', 0);
});

test('the search finds part of the name without accents, the SKU and the barcode, only of products for sale', function (string $typed): void {
    actingAs(staffWithRole(Roles::Attendant));
    $balloon = Product::factory()->create(['name' => 'Balão metalizado', 'sku' => 'BAL-MET', 'barcode' => '7891234567895']);
    Product::factory()->create(['name' => 'Vela', 'sku' => 'VELA-01', 'barcode' => null]);
    Product::factory()->create(['name' => 'Balão antigo', 'sku' => 'BAL-MET-2', 'is_active' => false]);

    expect(getJson(route('admin.point-of-sale.products', ['search' => $typed]))->assertOk()->json('*.id'))->toBe([$balloon->id]);
})->with(['balao', 'METAL', 'bal-met', '7891234567895']);

test('the same sale sent twice is recorded once, and one sent again with other data points to the first', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $vela = Product::factory()->create();
    Stock::receive($vela->id, 10);
    $sale = counterSale($vela);

    post(route('admin.point-of-sale.store'), $sale)->assertSessionHasNoErrors();
    post(route('admin.point-of-sale.store'), $sale)->assertSessionHasNoErrors();
    post(route('admin.point-of-sale.store'), [...$sale, 'items' => [['product_id' => $vela->id, 'quantity' => 5]]])
        ->assertRedirect(route('admin.point-of-sale.create'))
        ->assertInertiaFlash('toast.title', __('panel-admin::orders.pos.already_recorded'));

    assertDatabaseCount('orders', 1);
    expect(Stock::level($vela->id)->on_hand)->toBe(8);
});
