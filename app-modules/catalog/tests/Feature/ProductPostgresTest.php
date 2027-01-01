<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;

/*
 * The CHECK on prices exists only on Postgres (see the products migration).
 * These run in CI, which tests against Postgres, and are skipped on the local SQLite database.
 */
test('the database refuses a promotional price that is not lower than the price', function (): void {
    expect(fn () => Product::factory()->onPromotion(brl(1250))->create(['price_cents' => brl(1250)]))
        ->toThrow(QueryException::class, 'products_prices_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the database refuses a price of zero', function (): void {
    expect(fn () => Product::factory()->create(['price_cents' => brl(0)]))
        ->toThrow(QueryException::class, 'products_prices_check');
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');
