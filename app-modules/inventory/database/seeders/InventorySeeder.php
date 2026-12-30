<?php

declare(strict_types=1);

namespace Vevey\Inventory\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Vevey\Inventory\Actions\ReceiveStock;
use Vevey\Inventory\Actions\SetReorderPoint;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;

/**
 * Opening stock for local use: one receipt for every catalog product, posted through ReceiveStock like the panel
 * does, and a reorder point per product, some above the balance so the panel shows the alert. The catalog is read
 * through its table because the inventory does not import it (ADR 8). Never a negative balance: only a counter sale
 * makes one, and orders belong to another module.
 */
final class InventorySeeder extends Seeder
{
    public function run(ReceiveStock $receiveStock, SetReorderPoint $setReorderPoint): void
    {
        $productIds = DB::table('products')->whereNull('deleted_at')->orderBy('id')->pluck('id');

        if ($productIds->isEmpty()) {
            return;
        }

        $receiveStock->handle(new ReceiveStockData(
            operationId: (string) Str::uuid7(),
            userId: User::query()->where('email', 'admin@vevey.com')->value('id'),
            items: array_values($productIds->map(fn (string $productId): StockItemData => new StockItemData($productId, fake()->numberBetween(1, 60)))->all()),
            note: 'Estoque inicial (seed)',
        ));

        foreach ($productIds as $productId) {
            $setReorderPoint->handle($productId, fake()->numberBetween(5, 15));
        }
    }
}
