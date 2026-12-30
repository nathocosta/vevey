<?php

declare(strict_types=1);

use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\StockMovements\Pages\ListStockMovements;
use Vevey\PanelAdmin\Filament\Resources\StockMovements\StockMovementResource;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travel;

test('the movements page shows a product history newest first with where each movement came from', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create()->id;
    $order = Order::factory()->create(['number' => 'VV-2026-000102']);
    resolve(ReceiveStock::class)->handle(new ReceiveStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [new StockItemData(productId: $brigadeiro, quantity: 20)],
        document: 'NF 4512',
    ));
    travel(1)->hour();
    Stock::sellAtTheCounter($order->id, $brigadeiro, 2);
    $movements = StockMovement::query()->latest()->get();

    Livewire::test(ListStockMovements::class)
        ->assertOk()
        ->assertCanSeeTableRecords($movements, inOrder: true)
        ->assertSee('NF 4512')
        ->assertSee('VV-2026-000102');
});

test('the movements page filters the history of one product', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::receive($vela, 10);

    Livewire::test(ListStockMovements::class)
        ->filterTable('product', $brigadeiro)
        ->assertCanSeeTableRecords(StockMovement::query()->where('product_id', $brigadeiro)->get())
        ->assertCanNotSeeTableRecords(StockMovement::query()->where('product_id', $vela)->get());
});

test('the movements page offers no way to create, edit or delete a movement', function (): void {
    actingAs(staffWithRole(Roles::SuperAdmin));
    Stock::receive(Product::factory()->create()->id, 20);
    $movement = StockMovement::query()->sole();

    Livewire::test(ListStockMovements::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($movement))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($movement))
        ->assertActionDoesNotExist(TestAction::make('delete')->table()->bulk());
    expect(StockMovementResource::hasPage('create'))->toBeFalse()
        ->and(StockMovementResource::hasPage('edit'))->toBeFalse();
});

/*
 * A product taken out of the catalog keeps its history. Its stock rows still name it.
 */
test('a product removed from the catalog still shows its SKU and name in its history', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $product = Product::factory()->create(['sku' => 'VELA-OLD', 'name' => 'Vela fora de linha']);
    Stock::receive($product->id, 4);
    $product->delete();

    Livewire::test(ListStockMovements::class)
        ->assertSee('VELA-OLD')
        ->assertSee('Vela fora de linha');
});
