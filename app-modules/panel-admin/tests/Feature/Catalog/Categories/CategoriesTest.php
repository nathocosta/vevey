<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Factories\Sequence;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\patch;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * @param  array<string, mixed>  $fields
 * @return array<string, mixed>
 */
function categoryForm(array $fields = []): array
{
    return ['name' => 'Balões', 'slug' => 'baloes', 'parent_id' => '', 'description' => '', 'is_active' => true, ...$fields];
}

test('the owner creates a category and moves it under another', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $party = Category::factory()->create(['name' => 'Festa']);

    post(route('admin.categories.store'), categoryForm())->assertSessionHasNoErrors();
    $balloons = Category::query()->where('slug', 'baloes')->sole();
    put(route('admin.categories.update', $balloons), categoryForm(['parent_id' => $party->id]))->assertSessionHasNoErrors();

    expect($balloons->refresh()->parent_id)->toBe($party->id);
});

test('a category parent can only be a top-level category other than itself', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $party = Category::factory()->create();
    $balloons = Category::factory()->childOf($party)->create();
    $candy = Category::factory()->create();

    put(route('admin.categories.update', $candy), categoryForm(['parent_id' => $balloons->id]))->assertSessionHasErrors('parent_id');
    put(route('admin.categories.update', $candy), categoryForm(['parent_id' => $candy->id]))->assertSessionHasErrors('parent_id');
    put(route('admin.categories.update', $party), categoryForm(['parent_id' => $candy->id]))->assertSessionHasErrors('parent_id');

    expect($candy->refresh()->parent_id)->toBeNull();
});

test('a category in use is not deleted and the owner is told what uses it', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    app()->setLocale('pt_BR');
    $party = Category::factory()->create(['name' => 'Festa']);
    Category::factory()->childOf($party)->create(['name' => 'Balões']);
    $party->products()->attach(Product::factory()->count(7)->sequence(fn (Sequence $sequence): array => ['name' => 'Produto ' . $sequence->index])->create());

    delete(route('admin.categories.destroy', $party))
        ->assertInertiaFlash('toast.title', __('panel-admin::actions.deletion_blocked'))
        ->assertInertiaFlash('toast.description', '«Festa» ainda está em uso: 7 produto(s): Produto 0, Produto 1, Produto 2, Produto 3, Produto 4 e mais 2; 1 subcategoria(s): Balões. Mova-os para outra categoria antes de excluir.');

    expect($party->fresh())->not->toBeNull();
});

test('an unused category is deleted', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $category = Category::factory()->create();

    delete(route('admin.categories.destroy', $category))->assertInertiaFlash('toast.tone', 'success');

    expect($category->fresh())->toBeNull();
});

test('the owner puts the categories in order, each followed by its own', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $first = Category::factory()->create(['position' => 0]);
    $second = Category::factory()->create(['position' => 1]);
    $child = Category::factory()->childOf($second)->create(['position' => 2]);

    patch(route('admin.categories.order.update'), ['ids' => [$second->id, $child->id, $first->id]])->assertSessionHasNoErrors();

    expect(array_column(get(route('admin.categories.index'))->inertiaProps('categories'), 'id'))->toBe([$second->id, $child->id, $first->id]);
});

test('counter staff see the categories and change nothing', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $category = Category::factory()->create();

    get(route('admin.categories.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('can', ['create' => false, 'update' => false, 'reorder' => false, 'delete' => false]));
    delete(route('admin.categories.destroy', $category));

    expect($category->fresh())->not->toBeNull();
});
