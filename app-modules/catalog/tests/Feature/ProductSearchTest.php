<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;

/**
 * What the search needs exists only on Postgres (ADR 9). These run in CI, which tests against it.
 */
beforeEach(function (): void {
    foreach ([
        'Balão dourado' => null,
        'Balão metalizado azul' => null,
        'Bolo de chocolate' => 'Massa fofa, decorado com cereja',
        'Bolo de ninho com morango' => null,
        'Brigadeiro tradicional' => null,
        'Flor de papel' => null,
        'Prato descartável azul' => 'Ideal para festas infantis',
    ] as $name => $description) {
        Product::factory()->create(['name' => $name, 'description' => $description]);
    }
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

/**
 * @return list<string>
 */
function namesFor(string $term): array
{
    return array_values(Product::query()->search($term)->orderBy('name')->pluck('name')->all());
}

test('the search finds products the way people type', function (string $term, array $names): void {
    expect(namesFor($term))->toBe($names);
})->with([
    'no accent' => ['balao', ['Balão dourado', 'Balão metalizado azul']],
    'accent and capitals' => ['BALÃO', ['Balão dourado', 'Balão metalizado azul']],
    'plural in -ões' => ['balões dourados', ['Balão dourado']],
    'plural without accent' => ['baloes', ['Balão dourado', 'Balão metalizado azul']],
    'plural in -eis' => ['descartáveis', ['Prato descartável azul']],
    'plural in -res' => ['flores', ['Flor de papel']],
    'the other gender' => ['dourada', ['Balão dourado']],
    'a piece of a word' => ['metal', ['Balão metalizado azul']],
    'words in any order' => ['azul balao', ['Balão metalizado azul']],
    'connecting words do not count' => ['bolo com chocolate', ['Bolo de chocolate']],
    'the description' => ['festa infantil', ['Prato descartável azul']],
    'a synonym' => ['bexiga azul', ['Balão metalizado azul']],
    'a synonym in the plural' => ['bexigas', ['Balão dourado', 'Balão metalizado azul']],
    'letters swapped' => ['brigaderio', ['Brigadeiro tradicional']],
    'a wrong letter' => ['balao metalisado', ['Balão metalizado azul']],
    'without a word' => ['bolo -chocolate', ['Bolo de ninho com morango']],
    'an exact phrase' => ['"ninho com morango"', ['Bolo de ninho com morango']],
    'nothing like it' => ['geladeira', []],
    'only punctuation' => ['"', []],
    'a wildcard is only a character' => ['%', []],
]);

test('words that only look alike stay out when the word itself is found', function (): void {
    Product::factory()->create(['name' => 'Fita prata']);

    expect(namesFor('prata'))->toBe(['Fita prata'])->and(namesFor('prato azul'))->toBe(['Prato descartável azul']);
});

test('the search is satisfied by what the query can show, not by a product it leaves out', function (): void {
    Product::factory()->create(['name' => 'Brigadero antigo', 'is_active' => false]);

    expect(Product::query()->active()->search('brigadero')->pluck('name')->all())->toBe(['Brigadeiro tradicional']);
});

test('the SKU and the barcode are found whole, in any case', function (): void {
    $product = Product::factory()->create(['name' => 'Vela', 'sku' => 'VEL-01', 'barcode' => '7891234567895']);

    expect(Product::query()->search('vel-01')->pluck('id')->all())->toBe([$product->id])
        ->and(Product::query()->search('7891234567895')->pluck('id')->all())->toBe([$product->id]);
});

test('the closest name comes first', function (): void {
    Product::factory()->create(['name' => 'Azulejo decorativo']);

    expect(Product::query()->search('azul')->closestTo('azul')->orderBy('name')->pluck('name')->all())->toBe(['Balão metalizado azul', 'Prato descartável azul', 'Azulejo decorativo']);
});

test('a product renamed is found by the new name', function (): void {
    Product::query()->where('name', 'Flor de papel')->sole()->update(['name' => 'Guirlanda']);

    expect(namesFor('guirlandas'))->toBe(['Guirlanda'])->and(namesFor('flor de papel'))->toBe([]);
});
