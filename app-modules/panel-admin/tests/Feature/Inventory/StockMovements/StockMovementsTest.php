<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

/**
 * @param  array<string, string>  $filters
 * @return list<array<string, mixed>>
 */
function listedMovements(array $filters = []): array
{
    return get(route('admin.stock-movements.index', ['filter' => $filters]))->assertOk()->inertiaProps('page.rows');
}

test('the movements show a product history newest first with where each one came from', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create(['number' => 'VV-2026-000102']);
    resolve(ReceiveStock::class)->handle(new ReceiveStockData((string) Str::uuid7(), null, [new StockItemData($brigadeiro, 20)], 'NF 4512'));
    travel(1)->hour();
    Stock::sellAtTheCounter($order->id, $brigadeiro, 2);

    [$sale, $receipt] = listedMovements();

    expect($sale['origin'])->toContain('VV-2026-000102')
        ->and($sale['orderId'])->toBe($order->id)
        ->and($sale['quantity'])->toBe(-2)
        ->and($sale['balanceAfter'])->toBe(18)
        ->and($receipt['origin'])->toContain('NF 4512')
        ->and($receipt['orderId'])->toBeNull();
});

test('the movements are filtered by product, reason and direction', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    [$brigadeiro, $vela] = Product::factory()->count(2)->create()->modelKeys();
    Stock::receive($brigadeiro, 20);
    Stock::receive($vela, 10);
    Stock::sellAtTheCounter(Order::factory()->create()->id, $vela, 1);

    get(route('admin.stock-movements.index', ['filter' => ['product' => $brigadeiro]]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->has('page.rows', 1)
        ->where('product.value', $brigadeiro));
    expect(listedMovements(['product' => $vela]))->toHaveCount(2)
        ->and(listedMovements(['reason' => 'purchase']))->toHaveCount(2)
        ->and(listedMovements(['direction' => 'out']))->toHaveCount(1);
});

/*
 * A product taken out of the catalog keeps its history. Its stock rows still name it.
 */
test('a product removed from the catalog still shows its SKU and name in its history', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $product = Product::factory()->create(['sku' => 'VELA-OLD', 'name' => 'Vela fora de linha']);
    Stock::receive($product->id, 4);
    $product->delete();

    expect(listedMovements()[0])->toMatchArray(['sku' => 'VELA-OLD', 'name' => 'Vela fora de linha']);
});
