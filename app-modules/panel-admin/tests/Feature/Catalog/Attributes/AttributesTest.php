<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;
use Vevey\Permissions\Enums\Roles;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

/**
 * Cor: Azul (used by one product) and Rosa (unused).
 *
 * @return array{color: Attribute, blue: AttributeValue, pink: AttributeValue}
 */
function colors(): array
{
    $color = Attribute::factory()->create(['name' => 'Cor', 'slug' => 'cor']);
    $blue = AttributeValue::factory()->for($color)->create(['value' => 'Azul', 'slug' => 'azul']);
    $pink = AttributeValue::factory()->for($color)->create(['value' => 'Rosa', 'slug' => 'rosa']);
    $blue->products()->attach(Product::factory()->create());

    return ['color' => $color, 'blue' => $blue, 'pink' => $pink];
}

/**
 * @return array{id: string, value: string, slug: string}
 */
function valueLine(AttributeValue $value): array
{
    return ['id' => $value->id, 'value' => $value->value, 'slug' => $value->slug];
}

test('the owner creates an attribute with its values in one form', function (): void {
    actingAs(staffWithRole(Roles::Admin));

    post(route('admin.attributes.store'), ['name' => 'Cor', 'slug' => 'cor', 'values' => [['value' => 'Azul', 'slug' => 'azul'], ['value' => 'Rosa', 'slug' => 'rosa']]])->assertSessionHasNoErrors();

    expect(Attribute::query()->where('slug', 'cor')->sole()->values->pluck('value')->sort()->values()->all())->toBe(['Azul', 'Rosa']);
    get(route('admin.attributes.index', ['filter' => ['search' => 'cor']]))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('page.rows', 1)->has('page.rows.0.values', 2));
});

test('a value is renamed, one is added and an unused one is removed in the same save', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    ['color' => $color, 'blue' => $blue, 'pink' => $pink] = colors();

    put(route('admin.attributes.update', $color), ['name' => 'Cor', 'slug' => 'cor', 'values' => [
        [...valueLine($blue), 'value' => 'Azul claro'],
        ['id' => null, 'value' => 'Verde', 'slug' => 'verde'],
    ]])->assertSessionHasNoErrors();

    expect($blue->fresh()?->value)->toBe('Azul claro')
        ->and($pink->fresh())->toBeNull()
        ->and($color->values()->where('slug', 'verde')->exists())->toBeTrue();
});

test('removing a value in use fails with the value named', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    ['color' => $color, 'blue' => $blue, 'pink' => $pink] = colors();

    put(route('admin.attributes.update', $color), ['name' => 'Cor', 'slug' => 'cor', 'values' => [valueLine($pink)]])->assertSessionHasErrors('values');

    expect(session('errors')->first('values'))->toContain('Azul (1')
        ->and($blue->fresh())->not->toBeNull();
});

test('a value of another attribute is not taken over', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    ['color' => $color] = colors();
    $large = AttributeValue::factory()->create(['value' => 'Grande']);

    put(route('admin.attributes.update', $color), ['name' => 'Cor', 'slug' => 'cor', 'values' => [valueLine($large)]])->assertSessionHasErrors('values.0.id');

    expect($large->fresh()?->attribute_id)->toBe($large->attribute_id);
});

test('an attribute whose values products use is not deleted; one nobody uses goes with its values', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    ['color' => $color] = colors();
    $unused = AttributeValue::factory()->create();

    delete(route('admin.attributes.destroy', $color))->assertInertiaFlash('toast.title', __('panel-admin::actions.deletion_blocked'));
    delete(route('admin.attributes.destroy', $unused->attribute_id))->assertInertiaFlash('toast.tone', 'success');

    expect($color->fresh())->not->toBeNull()
        ->and($unused->fresh())->toBeNull();
});
