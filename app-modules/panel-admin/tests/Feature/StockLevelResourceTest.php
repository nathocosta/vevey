<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\Pages\ListStockLevels;
use Vevey\PanelAdmin\Filament\Resources\StockLevels\StockLevelResource;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\get;
use function Pest\Laravel\travel;

test('staff see the balance of every product with its SKU and name', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create(['sku' => 'BRIG-TRAD-UN', 'name' => 'Brigadeiro tradicional']);
    Stock::receive($brigadeiro->id, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro->id, 3);

    Livewire::test(ListStockLevels::class)
        ->assertOk()
        ->assertCanSeeTableRecords([Stock::level($brigadeiro->id)])
        ->assertSee('BRIG-TRAD-UN')
        ->assertSee('Brigadeiro tradicional')
        ->assertTableColumnStateSet('available', 17, Stock::level($brigadeiro->id));
});

/*
 * ADR 2, decided 2026-12-20: the panel, a site reservation and anyone asking StockAvailability get the same answer,
 * even with an expired reservation that the job (not running) never marked released.
 */
test('the panel shows the same availability a reservation is checked against, with the job stopped', function (): void {
    freezeSecond();
    actingAs(staffWithRole(Roles::Admin));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 8);
    travel(31)->minutes();
    Stock::reserve(Order::factory()->create()->id, $brigadeiro, 5);

    $answered = Stock::availability($brigadeiro)->available;

    expect($answered)->toBe(15);
    Livewire::test(ListStockLevels::class)
        ->assertTableColumnStateSet('reserved', 5, Stock::level($brigadeiro))
        ->assertTableColumnStateSet('available', $answered, Stock::level($brigadeiro));
    expect(fn () => Stock::reserve(Order::factory()->create()->id, $brigadeiro, $answered + 1))
        ->toThrow(function (InsufficientStock $exception) use ($answered): void {
            expect($exception->shortages[0]->available)->toBe($answered);
        });
});

test('a user without an inventory role cannot open the balances', function (): void {
    actingAs(User::factory()->create());

    get(StockLevelResource::getUrl())->assertForbidden();
});

test('the filters list only the products below their reorder point or with a negative balance', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $low = Product::factory()->create()->id;
    $fine = Product::factory()->create()->id;
    $negative = Product::factory()->create()->id;
    Stock::receive($low, 3);
    Stock::receive($fine, 30);
    resolve(SetReorderPoint::class)->handle($low, 10);
    resolve(SetReorderPoint::class)->handle($fine, 10);
    Stock::sellAtTheCounter(Order::factory()->create()->id, $negative, 2);

    Livewire::test(ListStockLevels::class)
        ->filterTable('below_reorder_point')
        ->assertCanSeeTableRecords([Stock::level($low)])
        ->assertCanNotSeeTableRecords([Stock::level($fine), Stock::level($negative)])
        ->resetTableFilters()
        ->filterTable('negative')
        ->assertCanSeeTableRecords([Stock::level($negative)])
        ->assertCanNotSeeTableRecords([Stock::level($low), Stock::level($fine)]);
});

/*
 * ADR 2 and 5: on hand is never typed in. It changes only through a receipt, a count or a sale.
 */
test('the panel offers no way to type the on hand quantity', function (): void {
    actingAs(staffWithRole(Roles::SuperAdmin));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    Livewire::test(ListStockLevels::class)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table(Stock::level($brigadeiro)))
        ->assertActionDoesNotExist(TestAction::make('delete')->table(Stock::level($brigadeiro)));
    expect(StockLevelResource::hasPage('edit'))->toBeFalse()
        ->and(StockLevelResource::hasPage('create'))->toBeFalse();
});

test('logistics posts an invoice receipt that reaches the ledger', function (): void {
    $joana = staffWithRole(Roles::Logistics);
    actingAs($joana);
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    Repeater::fake();

    Livewire::test(ListStockLevels::class)
        ->callAction('receive', [
            'document' => 'NF 4512',
            'note' => 'Fornecedor Doce Sul',
            'items' => [
                ['product_id' => $brigadeiro, 'quantity' => 20],
                ['product_id' => $vela, 'quantity' => 10],
            ],
        ])
        ->assertHasNoActionErrors()
        ->assertNotified();

    assertDatabaseHas('stock_operations', ['type' => StockOperationType::Receipt->value, 'document' => 'NF 4512', 'user_id' => $joana->id]);
    assertDatabaseHas('stock_movements', ['product_id' => $brigadeiro, 'qty' => 20, 'reason' => StockMovementReason::Purchase->value, 'user_id' => $joana->id]);
    expect(Stock::level($vela)->on_hand)->toBe(10);
});

test('a receipt needs a product and a positive quantity on every line', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    Repeater::fake();

    Livewire::test(ListStockLevels::class)
        ->callAction('receive', [
            'items' => [['product_id' => null, 'quantity' => 0]],
        ])
        ->assertHasActionErrors([
            'items.0.product_id' => 'required',
            'items.0.quantity' => 'min',
        ]);

    expect(StockLevel::query()->exists())->toBeFalse();
});

/*
 * The operation id travels in a hidden field, so a tampered request can send anything. It becomes a form error
 * instead of a database error.
 */
test('an operation id that is not a uuid is a form error', function (string $action, array $line): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    Repeater::fake();

    Livewire::test(ListStockLevels::class)
        ->callAction($action, ['operation_id' => 'not-a-uuid', 'items' => [['product_id' => $brigadeiro, ...$line]]])
        ->assertHasActionErrors(['operation_id' => 'uuid']);

    expect(StockLevel::query()->exists())->toBeFalse();
})->with([
    'receipt' => ['receive', ['quantity' => 20]],
    'count' => ['count', ['counted_quantity' => 14]],
]);

/*
 * A domain refusal (here, the id of a receipt sent back as the id of a count) must reach the person as a message, not
 * as a server error.
 */
test('a count the inventory refuses is shown as an error message', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    $receipt = (string) Str::uuid7();
    resolve(ReceiveStock::class)->handle(new ReceiveStockData($receipt, null, [new StockItemData($brigadeiro, 20)]));
    Repeater::fake();

    Livewire::test(ListStockLevels::class)
        ->callAction('count', ['operation_id' => $receipt, 'items' => [['product_id' => $brigadeiro, 'counted_quantity' => 14]]])
        ->assertNotified(__('panel-admin::inventory.refused'));

    expect(Stock::level($brigadeiro)->on_hand)->toBe(20);
});

test('a product removed from the catalog still shows its SKU and name in the balances', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $product = Product::factory()->create(['sku' => 'VELA-OLD', 'name' => 'Vela fora de linha']);
    Stock::receive($product->id, 4);
    $product->delete();

    Livewire::test(ListStockLevels::class)
        ->assertSee('VELA-OLD')
        ->assertSee('Vela fora de linha');
});

test('a count typed in the panel records the difference with its reason', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 15);
    Repeater::fake();

    Livewire::test(ListStockLevels::class)
        ->callAction('count', [
            'note' => 'Contagem semanal',
            'items' => [['product_id' => $brigadeiro, 'counted_quantity' => 14, 'note' => 'quebra']],
        ])
        ->assertHasNoActionErrors()
        ->assertNotified();

    assertDatabaseHas('stock_movements', ['product_id' => $brigadeiro, 'qty' => -1, 'reason' => StockMovementReason::Adjustment->value, 'note' => 'quebra']);
});

test('counter staff do not get the receipt, count or reorder point actions', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    Livewire::test(ListStockLevels::class)
        ->assertActionHidden('receive')
        ->assertActionHidden('count')
        ->assertActionHidden(TestAction::make('reorderPoint')->table(Stock::level($brigadeiro)));
});

test('only the owner changes the reorder point', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    actingAs(staffWithRole(Roles::Logistics));
    Livewire::test(ListStockLevels::class)
        ->assertActionHidden(TestAction::make('reorderPoint')->table(Stock::level($brigadeiro)));

    actingAs(staffWithRole(Roles::Admin));
    Livewire::test(ListStockLevels::class)
        ->callAction(TestAction::make('reorderPoint')->table(Stock::level($brigadeiro)), ['reorder_point' => 10])
        ->assertHasNoActionErrors();

    expect(Stock::level($brigadeiro)->only(['on_hand', 'reorder_point']))->toBe(['on_hand' => 20, 'reorder_point' => 10]);
});
