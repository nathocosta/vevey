<?php

declare(strict_types=1);

use Vevey\Catalog\Actions\CreateAttribute;
use Vevey\Catalog\Actions\DeleteAttribute;
use Vevey\Catalog\Actions\UpdateAttribute;
use Vevey\Catalog\DTOs\AttributeValueItemData;
use Vevey\Catalog\DTOs\SaveAttributeData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\AttributeValueRepeated;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;

test('an attribute is created with its values', function (): void {
    $id = resolve(CreateAttribute::class)->handle(new SaveAttributeData('Cor', 'cor', [new AttributeValueItemData('Azul', 'azul'), new AttributeValueItemData('Rosa', 'rosa')]));

    expect(AttributeValue::query()->where('attribute_id', $id)->orderBy('value')->pluck('slug')->all())->toBe(['azul', 'rosa']);
});

test('a repeated slug is refused, of the attribute or between its values', function (): void {
    Attribute::factory()->create(['slug' => 'cor']);
    $create = resolve(CreateAttribute::class);

    expect(fn (): string => $create->handle(new SaveAttributeData('Cor', 'cor')))->toThrow(AlreadyInCatalog::class);
    expect(fn (): string => $create->handle(new SaveAttributeData('Tipo', 'tipo', [new AttributeValueItemData('Azul', 'azul'), new AttributeValueItemData('AZUL', 'azul')])))
        ->toThrow(AttributeValueRepeated::class);
});

test('an update renames, adds, removes and even swaps the slugs of the values', function (): void {
    $attribute = Attribute::factory()->create();
    [$blue, $pink, $old] = array_map(
        fn (string $slug): AttributeValue => AttributeValue::factory()->for($attribute)->create(['value' => $slug, 'slug' => $slug]),
        ['azul', 'rosa', 'velho'],
    );

    resolve(UpdateAttribute::class)->handle($attribute->id, new SaveAttributeData('Cor', 'cor', [
        new AttributeValueItemData('Rosa', 'rosa', $blue->id),
        new AttributeValueItemData('Azul', 'azul', $pink->id),
        new AttributeValueItemData('Verde', 'verde'),
    ]));

    expect($blue->refresh()->slug)->toBe('rosa')
        ->and($pink->refresh()->slug)->toBe('azul')
        ->and($attribute->values()->where('slug', 'verde')->exists())->toBeTrue()
        ->and(AttributeValue::query()->whereKey($old->id)->exists())->toBeFalse();
});

test('a value products use does not go, alone or with its attribute, even when the product is in the trash', function (): void {
    $attribute = Attribute::factory()->create(['name' => 'Cor']);
    $value = AttributeValue::factory()->for($attribute)->create(['value' => 'Azul']);
    $product = Product::factory()->create();
    $product->attributeValues()->attach($value);
    $product->delete();

    $refusal = function (AttributeValuesInUse $refusal): void {
        expect($refusal->productsByValue)->toBe(['Azul' => 1]);
    };

    expect(fn () => resolve(UpdateAttribute::class)->handle($attribute->id, new SaveAttributeData('Cor', 'cor')))->toThrow($refusal);
    expect(fn () => resolve(DeleteAttribute::class)->handle($attribute->id))->toThrow($refusal);

    $product->forceDelete();
    resolve(DeleteAttribute::class)->handle($attribute->id);
    expect(Attribute::query()->whereKey($attribute->id)->exists())->toBeFalse();
});
