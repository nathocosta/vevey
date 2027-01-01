<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Category;
use Vevey\PanelSite\Tests\Support\Rows;
use Vevey\PanelSite\Tests\Support\Shelf;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

test('values of one attribute add up and different attributes narrow the list', function (string $attributes, string $names): void {
    Shelf::product('A azul metalizado', ['Cor' => 'Azul', 'Tipo' => 'Metalizado']);
    Shelf::product('B azul látex', ['Cor' => 'Azul', 'Tipo' => 'Látex']);
    Shelf::product('C rosa látex', ['Cor' => 'Rosa', 'Tipo' => 'Látex']);

    get(route('site.products.index', ['filter' => ['attributes' => $attributes]]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('products/index')->where('page.rows', Rows::have('name', explode(', ', $names))));
})->with([
    'one value' => ['cor:azul', 'A azul metalizado, B azul látex'],
    'two values of one attribute' => ['cor:azul,cor:rosa', 'A azul metalizado, B azul látex, C rosa látex'],
    'two attributes' => ['cor:azul,tipo:latex', 'B azul látex'],
    'something odd' => ['azul', 'A azul metalizado, B azul látex, C rosa látex'],
]);

test('a category shows its subcategories too, and only filters that lead somewhere in it', function (): void {
    $party = Category::factory()->create(['slug' => 'festa', 'is_active' => true, 'parent_id' => null]);
    $balloons = Category::factory()->create(['slug' => 'baloes', 'is_active' => true, 'parent_id' => $party->id]);
    Shelf::product('Balão azul', ['Cor' => 'Azul'])->categories()->attach($balloons);
    Shelf::product('Caixa', ['Material' => 'Papel']);

    get(route('site.products.index', ['filter' => ['category' => 'festa']]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('category.slug', 'festa')
        ->where('page.rows', Rows::have('name', ['Balão azul']))
        ->where('facets', Rows::have('slug', ['cor'])));
});

test('the search finds by name and leaves out what is not for sale', function (): void {
    Shelf::product('Prato azul');
    Shelf::product('Prato rosa', fields: ['is_active' => false]);
    Shelf::product('Bolo');

    get(route('site.products.index', ['filter' => ['search' => 'prato']]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('page.rows', Rows::have('name', ['Prato azul'])));
});

test('the price order uses the price charged now', function (): void {
    Shelf::product('Caro', fields: ['price_cents' => brl(2000)]);
    Shelf::product('Em promoção', fields: ['price_cents' => brl(3000), 'promo_price_cents' => brl(500)]);

    get(route('site.products.index', ['sort' => 'price']))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('page.rows', Rows::have('name', ['Em promoção', 'Caro'])));
});

test('the item links to the same thing in the other colors', function (): void {
    $category = Category::factory()->create(['is_active' => true, 'parent_id' => null]);
    $blue = Shelf::product('Prato azul (10 unidades)', ['Cor' => 'Azul']);
    $pink = Shelf::product('Prato rosa (10 unidades)', ['Cor' => 'Rosa']);
    $cup = Shelf::product('Copo dourado (10 unidades)', ['Cor' => 'Dourado']);
    $category->products()->attach([$blue->id, $pink->id, $cup->id]);

    get(route('site.products.show', $blue->slug))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('products/show')
        ->where('product.name', 'Prato azul (10 unidades)')
        ->where('product.available', 10)
        ->where('product.colors', Rows::have('color', ['azul', 'rosa'])));
});

test('a product out of sale answers 404', function (): void {
    $inactive = Shelf::product('Balão branco', fields: ['is_active' => false]);
    $deleted = Shelf::product('Balão dourado');
    $deleted->delete();

    get(route('site.products.show', $inactive->slug))->assertNotFound();
    get(route('site.products.show', $deleted->slug))->assertNotFound();
});

test('the suggestions are the first products on sale the search finds', function (): void {
    foreach (range(1, 7) as $number) {
        Shelf::product("Prato {$number}");
    }
    Shelf::product('Prato fora de venda', fields: ['is_active' => false]);
    Shelf::product('Bolo', stock: 0);

    getJson(route('site.products.suggest', ['search' => 'prato']))->assertOk()->assertJsonCount(6)->assertJsonMissing(['name' => 'Prato fora de venda']);
    getJson(route('site.products.suggest', ['search' => 'bolo']))->assertJsonPath('0.name', 'Bolo')->assertJsonPath('0.isAvailable', false);
});

test('nothing is suggested for one letter or nothing typed', function (string $search): void {
    Shelf::product('Prato');

    getJson(route('site.products.suggest', ['search' => $search]))->assertOk()->assertExactJson([]);
})->with(['', ' ', 'p']);

test('a typo is forgiven inside a category, whatever exists in the others', function (): void {
    $sweets = Category::factory()->create(['slug' => 'doces', 'is_active' => true, 'parent_id' => null]);
    Shelf::product('Brigadeiro')->categories()->attach($sweets);
    Shelf::product('Brigadero de festa');

    get(route('site.products.index', ['filter' => ['search' => 'brigadero', 'category' => 'doces']]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('page.rows', Rows::have('name', ['Brigadeiro'])));
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('text no one can type does not break a page', function (string $address): void {
    Shelf::product('Balão', ['Cor' => 'Azul']);

    get($address)->assertOk();
})->with([
    'search' => ['/produtos?filter[search]=%ff'],
    'category' => ['/produtos?filter[category]=%ff'],
    'attributes' => ['/produtos?filter[attributes]=cor:%ff'],
    'null byte' => ['/produtos?filter[search]=a%00b'],
    'suggestions' => ['/busca/sugestoes?search=ab%ff'],
]);
