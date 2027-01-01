<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Actions\CountStock;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Exceptions\StockOperationIdTaken;
use Vevey\Inventory\Exceptions\StockOperationIsEmpty;
use Vevey\Inventory\Exceptions\StockQuantityIsNotPositive;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Tests\Support\Stock;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

test('a receipt puts every product of the invoice in the ledger under one operation', function (): void {
    $joana = User::factory()->create();
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;
    $operationId = (string) Str::uuid7();

    resolve(ReceiveStock::class)->handle(new ReceiveStockData(
        operationId: $operationId,
        userId: $joana->id,
        items: [
            new StockItemData(productId: $brigadeiro, quantity: 20),
            new StockItemData(productId: $vela, quantity: 10),
        ],
        document: 'NF 4512',
        note: 'Fornecedor Doce Sul',
    ));

    $operation = StockOperation::query()->findOrFail($operationId);
    expect($operation->type)->toBe(StockOperationType::Receipt)
        ->and($operation->document)->toBe('NF 4512')
        ->and($operation->note)->toBe('Fornecedor Doce Sul')
        ->and($operation->user_id)->toBe($joana->id);
    assertDatabaseHas('stock_movements', [
        'product_id' => $brigadeiro,
        'qty' => 20,
        'reason' => StockMovementReason::Purchase->value,
        'reference_type' => 'stock_operations',
        'reference_id' => $operationId,
        'balance_after' => 20,
        'user_id' => $joana->id,
    ]);
    assertDatabaseHas('stock_movements', ['product_id' => $vela, 'qty' => 10, 'reference_id' => $operationId, 'balance_after' => 10]);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(20)
        ->and(Stock::level($vela)->on_hand)->toBe(10);
});

test('a receipt on top of an existing balance records the balance after the movement', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    Stock::receive($brigadeiro, 20);

    Stock::receive($brigadeiro, 5);

    expect(StockMovement::query()->where('product_id', $brigadeiro)->orderBy('balance_after')->pluck('balance_after')->all())->toBe([20, 25])
        ->and(Stock::level($brigadeiro)->on_hand)->toBe(25);
});

test('submitting the same receipt twice records it once', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $receipt = new ReceiveStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [new StockItemData(productId: $brigadeiro, quantity: 20)],
    );

    resolve(ReceiveStock::class)->handle($receipt);
    resolve(ReceiveStock::class)->handle($receipt);

    assertDatabaseCount('stock_operations', 1);
    assertDatabaseCount('stock_movements', 1);
    expect(Stock::level($brigadeiro)->on_hand)->toBe(20);
});

test('the same product twice in one receipt becomes one movement with the summed quantity', function (): void {
    $brigadeiro = Product::factory()->create()->id;

    resolve(ReceiveStock::class)->handle(new ReceiveStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [
            new StockItemData(productId: $brigadeiro, quantity: 12),
            new StockItemData(productId: $brigadeiro, quantity: 8),
        ],
    ));

    assertDatabaseCount('stock_movements', 1);
    assertDatabaseHas('stock_movements', ['product_id' => $brigadeiro, 'qty' => 20, 'balance_after' => 20]);
});

test('a receipt is refused and records nothing when a quantity is not positive', function (int $quantity): void {
    $brigadeiro = Product::factory()->create()->id;
    $vela = Product::factory()->create()->id;

    expect(fn () => resolve(ReceiveStock::class)->handle(new ReceiveStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [
            new StockItemData(productId: $brigadeiro, quantity: 20),
            new StockItemData(productId: $vela, quantity: $quantity),
        ],
    )))->toThrow(StockQuantityIsNotPositive::class);

    assertDatabaseCount('stock_operations', 0);
    assertDatabaseCount('stock_movements', 0);
    assertDatabaseCount('stock_levels', 0);
})->with(['zero' => 0, 'negative' => -3]);

test('a receipt without items is refused', function (): void {
    expect(fn () => resolve(ReceiveStock::class)->handle(new ReceiveStockData(
        operationId: (string) Str::uuid7(),
        userId: null,
        items: [],
    )))->toThrow(StockOperationIsEmpty::class);

    assertDatabaseCount('stock_operations', 0);
});

test('a receipt with the operation id of a count is refused', function (): void {
    $brigadeiro = Product::factory()->create()->id;
    $count = (string) Str::uuid7();
    resolve(CountStock::class)->handle(new CountStockData($count, null, [new CountedStockItemData($brigadeiro, 5)]));

    expect(fn () => resolve(ReceiveStock::class)->handle(new ReceiveStockData($count, null, [new StockItemData($brigadeiro, 20)])))
        ->toThrow(StockOperationIdTaken::class);

    expect(Stock::level($brigadeiro)->on_hand)->toBe(5);
});
