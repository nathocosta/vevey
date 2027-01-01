<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Exceptions;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Category;
use Vevey\PanelSite\Features\Catalog\Home\Queries\PartyColorsQuery;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Tests\Support\Rows;
use Vevey\PanelSite\Tests\Support\Shelf;

use function Pest\Laravel\get;

test('the menu has the categories with something to sell, in the order the shop gave them', function (): void {
    $sweets = Category::factory()->create(['name' => 'Doces', 'slug' => 'doces', 'position' => 2, 'is_active' => true, 'parent_id' => null]);
    $party = Category::factory()->create(['name' => 'Festa', 'slug' => 'festa', 'position' => 1, 'is_active' => true, 'parent_id' => null]);
    $cakes = Category::factory()->create(['name' => 'Bolos', 'slug' => 'bolos', 'position' => 1, 'is_active' => true, 'parent_id' => $sweets->id]);
    $balloons = Category::factory()->create(['name' => 'Balões', 'slug' => 'baloes', 'position' => 1, 'is_active' => true, 'parent_id' => $party->id]);
    Category::factory()->create(['name' => 'Vazia', 'slug' => 'vazia', 'position' => 2, 'is_active' => true, 'parent_id' => $party->id]);
    Shelf::product('Bolo')->categories()->attach($cakes);
    Shelf::product('Balão')->categories()->attach($balloons);

    get(route('site.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('store.categories', Rows::have('slug', ['baloes', 'bolos']))->where('store.categories', Rows::have('group', ['Festa', 'Doces'])));
});

test('the menu leaves no category out, however many there are', function (): void {
    foreach (range(1, 12) as $position) {
        $category = Category::factory()->create(['position' => $position, 'is_active' => true, 'parent_id' => null]);
        Shelf::product("Produto {$position}")->categories()->attach($category);
    }

    get(route('site.home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('store.categories', 12));
});

test('an address that does not exist shows an error inside the store, and the panel keeps its own', function (): void {
    resolve(Cart::class)->put(Shelf::product('Balão')->id, 2);

    get('/nao-existe')->assertNotFound()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('errors/show')->where('title', 'Não achamos esta página')->where('store.cartCount', 2));
    get('/admin/nao-existe')->assertRedirect(route('admin.login'));
});

test('a failure of the store shows its own page', function (): void {
    config()->set('app.debug', false);
    Exceptions::fake();
    app()->bind(PartyColorsQuery::class, fn (): never => throw new RuntimeException('boom'));

    get(route('site.home'))->assertInternalServerError()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('errors/show')->where('title', 'Algo deu errado na loja'));
});
