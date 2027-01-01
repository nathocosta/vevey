<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Exceptions\InsufficientStock;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Tests\Support\Stock;
use Vevey\Orders\Models\Order;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\freezeSecond;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

/**
 * @param  array<string, string>  $filters
 * @return array<string, array<string, mixed>>
 */
function listedLevels(array $filters = []): array
{
    return array_column(get(route('admin.stock-levels.index', ['filter' => $filters]))->assertOk()->inertiaProps('page.rows'), null, 'productId');
}

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function receiptForm(string $productId, array $fields = []): array
{
    return ['operation_id' => (string) Str::uuid7(), 'document' => '', 'note' => '', 'items' => [['product_id' => $productId, 'quantity' => 20]], ...$fields];
}

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function countForm(string $productId, int $counted, array $fields = []): array
{
    return ['operation_id' => (string) Str::uuid7(), 'note' => '', 'items' => [['product_id' => $productId, 'counted_quantity' => $counted, 'note' => 'quebra']], ...$fields];
}

test('staff see the balance of every product with its SKU and name', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create(['sku' => 'BRIG-TRAD-UN', 'name' => 'Brigadeiro tradicional']);
    Stock::receive($brigadeiro->id, 20);
    Stock::reserve(Order::factory()->create()->id, $brigadeiro->id, 3);

    $level = listedLevels(['search' => 'brig-trad'])[$brigadeiro->id];

    expect($level['sku'])->toBe('BRIG-TRAD-UN')
        ->and($level['name'])->toBe('Brigadeiro tradicional')
        ->and($level['available'])->toBe(17)
        ->and(listedLevels(['search' => 'vela']))->toBe([]);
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
    $level = listedLevels()[$brigadeiro];

    expect($answered)->toBe(15)
        ->and($level['reserved'])->toBe(5)
        ->and($level['available'])->toBe($answered)
        ->and(fn () => Stock::reserve(Order::factory()->create()->id, $brigadeiro, $answered + 1))
        ->toThrow(function (InsufficientStock $exception) use ($answered): void {
            expect($exception->shortages[0]->available)->toBe($answered);
        });
});

test('a user without an inventory role cannot open the balances', function (): void {
    actingAs(User::factory()->create());

    get(route('admin.stock-levels.index'))->assertForbidden();
});

test('the filters list only the products below their reorder point or with a negative balance', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    [$low, $fine, $negative] = Product::factory()->count(3)->create()->modelKeys();
    Stock::receive($low, 3);
    Stock::receive($fine, 30);
    resolve(SetReorderPoint::class)->handle($low, 10);
    resolve(SetReorderPoint::class)->handle($fine, 10);
    Stock::sellAtTheCounter(Order::factory()->create()->id, $negative, 2);

    expect(array_keys(listedLevels(['below_reorder_point' => '1'])))->toBe([$low])
        ->and(array_keys(listedLevels(['negative' => '1'])))->toBe([$negative]);
});

test('logistics posts an invoice receipt that reaches the ledger, once', function (): void {
    $joana = staffWithRole(Roles::Logistics);
    actingAs($joana);
    [$brigadeiro, $vela] = Product::factory()->count(2)->create()->modelKeys();
    $receipt = receiptForm($brigadeiro, [
        'document' => 'NF 4512',
        'note' => 'Fornecedor Doce Sul',
        'items' => [['product_id' => $brigadeiro, 'quantity' => 20], ['product_id' => $vela, 'quantity' => 10]],
    ]);

    post(route('admin.stock-levels.receipts.store'), $receipt)->assertSessionHasNoErrors()->assertInertiaFlash('toast.tone', 'success');
    post(route('admin.stock-levels.receipts.store'), $receipt)->assertSessionHasNoErrors();

    assertDatabaseHas('stock_operations', ['type' => StockOperationType::Receipt->value, 'document' => 'NF 4512', 'user_id' => $joana->id]);
    assertDatabaseHas('stock_movements', ['product_id' => $brigadeiro, 'qty' => 20, 'reason' => StockMovementReason::Purchase->value, 'user_id' => $joana->id]);
    expect(Stock::level($vela)->on_hand)->toBe(10);
});

test('a receipt needs a product and a positive quantity on every line, and an id that is a uuid', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;

    post(route('admin.stock-levels.receipts.store'), receiptForm($brigadeiro, ['items' => [['product_id' => null, 'quantity' => 0]]]))->assertSessionHasErrors(['items.0.product_id', 'items.0.quantity']);
    post(route('admin.stock-levels.receipts.store'), receiptForm($brigadeiro, ['operation_id' => 'not-a-uuid']))->assertSessionHasErrors('operation_id');
    post(route('admin.stock-levels.counts.store'), countForm($brigadeiro, 14, ['operation_id' => 'not-a-uuid']))->assertSessionHasErrors('operation_id');

    expect(StockLevel::query()->exists())->toBeFalse();
});

test('a product deleted while the screen was open takes no receipt and no count', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $deleted = Product::factory()->trashed()->create()->id;

    post(route('admin.stock-levels.receipts.store'), receiptForm($deleted))->assertSessionHasErrors('items.0.product_id');
    post(route('admin.stock-levels.counts.store'), countForm($deleted, 3))->assertSessionHasErrors('items.0.product_id');

    expect(StockLevel::query()->exists())->toBeFalse();
});

test('a count records the difference with its reason', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 15);

    post(route('admin.stock-levels.counts.store'), countForm($brigadeiro, 14))->assertSessionHasNoErrors()->assertInertiaFlash('toast.tone', 'success');

    assertDatabaseHas('stock_movements', ['product_id' => $brigadeiro, 'qty' => -1, 'reason' => StockMovementReason::Adjustment->value, 'note' => 'quebra']);
});

/*
 * A domain refusal (here, the id of a receipt sent back as the id of a count) must reach the person as a message, not
 * as a server error.
 */
test('a count the inventory refuses is shown as an error message', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $brigadeiro = Product::factory()->create()->id;
    $receipt = receiptForm($brigadeiro);
    post(route('admin.stock-levels.receipts.store'), $receipt);

    post(route('admin.stock-levels.counts.store'), countForm($brigadeiro, 14, ['operation_id' => $receipt['operation_id']]))->assertSessionHasErrors(['items' => __('panel-admin::inventory.refused_body')]);

    expect(Stock::level($brigadeiro)->on_hand)->toBe(20);
});

test('a product removed from the catalog still shows its SKU and name in the balances', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $product = Product::factory()->create(['sku' => 'VELA-OLD', 'name' => 'Vela fora de linha']);
    Stock::receive($product->id, 4);
    $product->delete();

    expect(listedLevels()[$product->id]['name'])->toBe('Vela fora de linha');
});

test('counter staff post no receipt, no count and no reorder point', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    get(route('admin.stock-levels.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('can.post', false)->where('can.setReorderPoint', false));
    post(route('admin.stock-levels.receipts.store'), receiptForm($brigadeiro));
    post(route('admin.stock-levels.counts.store'), countForm($brigadeiro, 1));
    patch(route('admin.stock-levels.reorder-point.update', $brigadeiro), ['reorder_point' => 5]);

    expect(Stock::level($brigadeiro)->only(['on_hand', 'reorder_point']))->toBe(['on_hand' => 20, 'reorder_point' => null]);
});

test('only the owner changes the reorder point, and can take it away', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);
    actingAs(staffWithRole(Roles::Logistics));
    patch(route('admin.stock-levels.reorder-point.update', $brigadeiro), ['reorder_point' => 5]);
    expect(Stock::level($brigadeiro)->reorder_point)->toBeNull();

    actingAs(staffWithRole(Roles::Admin));
    patch(route('admin.stock-levels.reorder-point.update', $brigadeiro), ['reorder_point' => '10'])->assertSessionHasNoErrors();
    expect(Stock::level($brigadeiro)->only(['on_hand', 'reorder_point']))->toBe(['on_hand' => 20, 'reorder_point' => 10]);
    patch(route('admin.stock-levels.reorder-point.update', $brigadeiro), ['reorder_point' => ''])->assertSessionHasNoErrors();
    expect(Stock::level($brigadeiro)->reorder_point)->toBeNull();
});

test('the product search of the stock finds part of the name without accents', function (): void {
    actingAs(staffWithRole(Roles::Logistics));
    $balloon = Product::factory()->create(['name' => 'Balão metalizado', 'sku' => 'BAL-MET']);
    Product::factory()->create(['name' => 'Vela', 'sku' => 'VELA-01']);

    expect(getJson(route('admin.stock-levels.products', ['search' => 'balao']))->assertOk()->json('*.value'))->toBe([$balloon->id]);
});
