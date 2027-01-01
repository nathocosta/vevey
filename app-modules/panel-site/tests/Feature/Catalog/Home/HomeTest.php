<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Vevey\PanelSite\Tests\Support\Rows;
use Vevey\PanelSite\Tests\Support\Shelf;

use function Pest\Laravel\get;

test('the home opens in the color with more products and fills the grid with what has no color', function (): void {
    Shelf::product('Balão azul', ['Cor' => 'Azul']);
    Shelf::product('Prato azul', ['Cor' => 'Azul']);
    Shelf::product('Balão rosa', ['Cor' => 'Rosa']);
    Shelf::product('Bolo de chocolate');

    get(route('site.home'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('home/index')
        ->where('color.slug', 'azul')
        ->where('colors', Rows::have('slug', ['azul', 'rosa']))
        ->where('products', Rows::have('name', ['Balão azul', 'Prato azul', 'Bolo de chocolate'])));
});

test('the address chooses the color, and one the store does not have falls back to the first', function (string $color, string $shown): void {
    Shelf::product('Balão azul', ['Cor' => 'Azul']);
    Shelf::product('Prato azul', ['Cor' => 'Azul']);
    Shelf::product('Balão rosa', ['Cor' => 'Rosa']);

    get(route('site.home', ['cor' => $color]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('color.slug', $shown));
})->with([
    'has it' => ['rosa', 'rosa'],
    'does not' => ['xadrez', 'azul'],
]);

test('a color whose products are all out of sale is not offered', function (): void {
    Shelf::product('Balão branco', ['Cor' => 'Branco'], fields: ['is_active' => false]);
    Shelf::product('Balão dourado', ['Cor' => 'Dourado'])->delete();

    get(route('site.home'))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('colors', [])->where('color', null)->where('products', []));
});

test('what is in stock comes before what is sold out', function (): void {
    Shelf::product('Balão azul', ['Cor' => 'Azul'], stock: 0);
    Shelf::product('Prato azul', ['Cor' => 'Azul']);

    get(route('site.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('products', Rows::have('name', ['Prato azul', 'Balão azul']))
        ->where('products', Rows::have('isAvailable', [true, false])));
});

test('a sweet on promotion that is not in the grid is the offer, with both prices', function (): void {
    foreach (range(1, 5) as $number) {
        Shelf::product("Prato {$number}", ['Cor' => 'Azul']);
    }
    Shelf::product('Cento de brigadeiro', fields: ['price_cents' => brl(22000), 'promo_price_cents' => brl(19900)]);

    get(route('site.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('offer.priceCents', 19900)
        ->where('offer.oldPriceCents', 22000));
});

test('what is in stock shows even behind many that are sold out', function (): void {
    foreach (range(10, 45) as $number) {
        Shelf::product("Balão {$number}", ['Cor' => 'Azul'], stock: 0);
    }
    Shelf::product('Prato azul', ['Cor' => 'Azul']);

    get(route('site.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('products.0.name', 'Prato azul')->where('products.1.isAvailable', false));
});
