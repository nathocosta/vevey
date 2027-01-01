<?php

declare(strict_types=1);

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Pages\PointOfSale;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\get;

/**
 * @return array<string, mixed>
 */
function counterSale(Product $product, int $quantity = 2): array
{
    return [
        'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
        'payment_method' => 'cash',
    ];
}

test('the attendant sells at the counter and the screen is ready for the next customer', function (): void {
    $ana = staffWithRole(Roles::Attendant);
    actingAs($ana);
    $vela = Product::factory()->create(['price_cents' => brl(1250), 'promo_price_cents' => null]);
    Stock::receive($vela->id, 10);
    Repeater::fake();

    $page = Livewire::test(PointOfSale::class);
    $firstId = $page->get('orderId');
    $page->fillForm(counterSale($vela))
        ->assertSee("R\$\u{A0}25,00")
        ->call('sell')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $order = Order::query()->sole();
    expect($order->id)->toBe($firstId)
        ->and($order->channel->isPos())->toBeTrue()
        ->and($order->seller_id)->toBe($ana->id)
        ->and($order->customer_name)->toBe('Cliente do balcão')
        ->and($order->total_cents->isEqualTo(brl(2500)))->toBeTrue()
        ->and($order->fulfillment_status->isDelivered())->toBeTrue()
        ->and(Stock::level($vela->id)->on_hand)->toBe(8)
        ->and($page->get('orderId'))->not->toBe($firstId)
        ->and($page->get('data.payment_method'))->toBeNull();
});

test('logistics does not sell', function (): void {
    actingAs(staffWithRole(Roles::Logistics));

    get(PointOfSale::getUrl())->assertForbidden();
});

test('a sale needs a product for sale, a quantity and a payment method', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $inactive = Product::factory()->create(['is_active' => false]);
    Repeater::fake();

    Livewire::test(PointOfSale::class)
        ->fillForm(['items' => [['product_id' => $inactive->id, 'quantity' => 0]], 'payment_method' => null])
        ->call('sell')
        ->assertHasFormErrors(['items.0.product_id', 'items.0.quantity' => 'min', 'payment_method' => 'required']);

    assertDatabaseCount('orders', 0);
});

test('the search finds part of the name without accents, the SKU and the barcode, only of products for sale', function (string $typed): void {
    actingAs(staffWithRole(Roles::Attendant));
    $balloon = Product::factory()->create(['name' => 'Balão metalizado', 'sku' => 'BAL-MET', 'barcode' => '7891234567895']);
    Product::factory()->create(['name' => 'Vela', 'sku' => 'VELA-01', 'barcode' => null]);
    Product::factory()->create(['name' => 'Balão antigo', 'sku' => 'BAL-MET-2', 'is_active' => false]);
    Repeater::fake();

    Livewire::test(PointOfSale::class)
        ->assertFormFieldExists('items.0.product_id', fn (Select $field): bool => array_keys($field->getSearchResults($typed)) === [$balloon->id]);
})->with(['balao', 'METAL', 'bal-met', '7891234567895']);

test('the order id cannot be changed from the browser', function (): void {
    actingAs(staffWithRole(Roles::Attendant));

    expect(fn () => Livewire::test(PointOfSale::class)->set('orderId', 'other'))->toThrow(CannotUpdateLockedPropertyException::class);
});

test('a sale already recorded with other data is not sold again: the screen points to it and starts over', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $vela = Product::factory()->create();
    Repeater::fake();
    $page = Livewire::test(PointOfSale::class);
    Order::factory()->create()->forceFill(['id' => $page->get('orderId')])->save();
    $orderId = $page->get('orderId');

    $page->fillForm(counterSale($vela))->call('sell')->assertNotified(__('panel-admin::orders.pos.already_recorded'));

    expect($page->get('orderId'))->not->toBe($orderId);
    assertDatabaseCount('orders', 1);
});
