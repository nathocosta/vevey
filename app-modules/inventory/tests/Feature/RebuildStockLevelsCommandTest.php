<?php

declare(strict_types=1);

use Illuminate\Testing\PendingCommand;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Tests\Support\Stock;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseCount;

/**
 * artisan('stock:rebuild'), which gives the pending command to assert on while console output is mocked.
 *
 * @param  array<string, bool|string>  $options
 */
function rebuildStock(array $options = []): PendingCommand
{
    $command = artisan('stock:rebuild', $options);
    throw_unless($command instanceof PendingCommand, LogicException::class, 'Console output is not mocked.');

    return $command;
}

/**
 * A brigadeiro whose cache says 15 on hand while the ledger says 14.
 */
function driftedBrigadeiro(): Product
{
    $brigadeiro = Product::factory()->create(['sku' => 'BRIG-TRAD-UN']);
    Stock::receive($brigadeiro->id, 14);
    StockLevel::query()->whereKey($brigadeiro->id)->update(['on_hand' => 15]);

    return $brigadeiro;
}

test('rebuild shows the drift and, once confirmed, fixes the cache from the ledger', function (): void {
    $brigadeiro = driftedBrigadeiro();

    rebuildStock()
        ->expectsTable(
            ['Produto', 'on_hand', 'ledger'],
            [[$brigadeiro->id, 15, 14]],
        )
        ->expectsConfirmation('Recalcular 1 produto(s) a partir do ledger?', 'yes')
        ->expectsOutputToContain('1 produto(s) recalculado(s). Nenhum movimento gravado.')
        ->assertSuccessful();

    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(14);
    assertDatabaseCount('stock_movements', 1);
});

test('declining the confirmation changes nothing', function (): void {
    $brigadeiro = driftedBrigadeiro();

    rebuildStock()
        ->expectsConfirmation('Recalcular 1 produto(s) a partir do ledger?', 'no')
        ->assertFailed();

    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(15);
});

test('a dry run only shows the drift', function (): void {
    $brigadeiro = driftedBrigadeiro();

    rebuildStock(['--dry-run' => true])
        ->doesntExpectOutputToContain('recalculado')
        ->assertSuccessful();

    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(15);
});

test('without a terminal to confirm it refuses to run unless forced', function (): void {
    $brigadeiro = driftedBrigadeiro();

    rebuildStock(['--no-interaction' => true])->assertFailed();
    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(15);

    rebuildStock(['--no-interaction' => true, '--force' => true])->assertSuccessful();
    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(14);
});

test('rebuild limited to one product leaves the others as they are', function (): void {
    $brigadeiro = driftedBrigadeiro();
    $vela = Product::factory()->create()->id;
    Stock::receive($vela, 10);
    StockLevel::query()->whereKey($vela)->update(['on_hand' => 99]);

    rebuildStock(['--product' => $brigadeiro->id, '--force' => true])->assertSuccessful();

    expect(Stock::level($brigadeiro->id)->on_hand)->toBe(14)
        ->and(Stock::level($vela)->on_hand)->toBe(99);
});

test('a cache that matches the ledger has nothing to rebuild', function (): void {
    Stock::receive(Product::factory()->create()->id, 10);

    rebuildStock()
        ->expectsOutputToContain('Nenhuma divergência')
        ->assertSuccessful();
});
