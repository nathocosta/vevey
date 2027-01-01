<?php

declare(strict_types=1);

use Vevey\Catalog\Actions\CreateCategory;
use Vevey\Catalog\Actions\DeleteCategory;
use Vevey\Catalog\Actions\ReorderCategories;
use Vevey\Catalog\Actions\UpdateCategory;
use Vevey\Catalog\DTOs\SaveCategoryData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\CategoryInUse;
use Vevey\Catalog\Exceptions\CategoryNestingRefused;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;

test('a new category goes after the others', function (): void {
    Category::factory()->create(['position' => 4]);

    $id = resolve(CreateCategory::class)->handle(new SaveCategoryData('Balões', 'baloes'));

    expect(Category::query()->findOrFail($id)->position)->toBe(5);
});

test('the slug of a category belongs to one category', function (): void {
    Category::factory()->create(['slug' => 'baloes']);

    expect(fn (): string => resolve(CreateCategory::class)->handle(new SaveCategoryData('Balões', 'baloes')))->toThrow(AlreadyInCatalog::class);
});

test('a category does not go under a subcategory, under itself, or anywhere when it has subcategories', function (): void {
    $party = Category::factory()->create();
    $balloons = Category::factory()->childOf($party)->create();
    $candy = Category::factory()->create();
    $update = resolve(UpdateCategory::class);

    foreach ([[$candy, $balloons], [$candy, $candy], [$party, $candy]] as [$category, $parent]) {
        expect(fn () => $update->handle($category->id, new SaveCategoryData('Nome', 'nome', $parent->id)))->toThrow(CategoryNestingRefused::class);
    }

    $update->handle($candy->id, new SaveCategoryData('Doces', 'doces', $party->id));
    expect($candy->refresh()->parent_id)->toBe($party->id);
});

test('a category in use is not deleted, and the refusal names what uses it', function (): void {
    $category = Category::factory()->create(['name' => 'Festa']);
    Category::factory()->childOf($category)->create(['name' => 'Balões']);
    $product = Product::factory()->create(['name' => 'Vela']);
    $product->categories()->attach($category);
    $product->delete();

    expect(fn () => resolve(DeleteCategory::class)->handle($category->id))->toThrow(function (CategoryInUse $refusal): void {
        expect([$refusal->name, $refusal->productsCount, $refusal->products, $refusal->subcategoriesCount, $refusal->subcategories])
            ->toBe(['Festa', 1, ['Vela'], 1, ['Balões']]);
    });

    $free = Category::factory()->create();
    resolve(DeleteCategory::class)->handle($free->id);
    expect(Category::query()->whereKey($free->id)->exists())->toBeFalse();
});

test('categories take the order given, and one left out goes to the end', function (): void {
    [$a, $b, $c] = [Category::factory()->create(['position' => 0]), Category::factory()->create(['position' => 1]), Category::factory()->create(['position' => 2])];

    resolve(ReorderCategories::class)->handle([$c->id, $a->id]);

    expect(Category::query()->orderBy('position')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id]);
});
