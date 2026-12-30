<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Database\Seeders\InventorySeeder;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Events\StockLevelDiverged;
use Vevey\Inventory\Jobs\ReconcileStockLevels;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockOperation;

use function Pest\Laravel\seed;

test('the seeder opens the stock of the catalog with one receipt that the ledger backs', function (): void {
    $products = Product::factory()->count(5)->create();
    $deleted = Product::factory()->create();
    $deleted->delete();

    seed(InventorySeeder::class);
    Event::fake([StockLevelDiverged::class]);
    resolve(ReconcileStockLevels::class)->handle();

    $operation = StockOperation::query()->sole();
    expect($operation->type)->toBe(StockOperationType::Receipt)
        ->and($operation->note)->toBe('Estoque inicial (seed)');
    expect(StockLevel::query()->pluck('product_id')->all())->toEqualCanonicalizing($products->modelKeys())
        ->and(StockLevel::query()->whereNull('reorder_point')->exists())->toBeFalse()
        ->and(StockLevel::query()->where('on_hand', '<', 0)->exists())->toBeFalse();
    Event::assertNotDispatched(StockLevelDiverged::class);
});
