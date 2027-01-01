<?php

declare(strict_types=1);

use App\Exceptions\TextIsBlank;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Vevey\Catalog\Actions\AddProductImages;
use Vevey\Catalog\Actions\CreateProduct;
use Vevey\Catalog\Actions\DeleteProduct;
use Vevey\Catalog\Actions\DeleteProductImage;
use Vevey\Catalog\Actions\DuplicateProduct;
use Vevey\Catalog\Actions\ReorderProductImages;
use Vevey\Catalog\Actions\RestoreProduct;
use Vevey\Catalog\Actions\UpdateProduct;
use Vevey\Catalog\DTOs\DuplicateProductData;
use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\PriceIsNotPositive;
use Vevey\Catalog\Exceptions\PromoPriceIsNotLower;
use Vevey\Catalog\Exceptions\SlugIsInvalid;
use Vevey\Catalog\Exceptions\TooManyImages;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Category;
use Vevey\Catalog\Models\Product;

use function Pest\Laravel\assertDatabaseCount;

/**
 * @param  array<string, mixed>  $fields
 */
function productData(array $fields = []): SaveProductData
{
    return new SaveProductData(...['name' => 'Balão azul', 'slug' => 'balao-azul', 'sku' => 'BAL-AZ', 'price' => brl(990), ...$fields]);
}

/**
 * @return list<string>
 */
function imageNames(Product $product): array
{
    return array_values($product->refresh()->getMedia(Product::IMAGES_COLLECTION)->map(fn ($image): string => $image->getKey())->all());
}

test('a product is created with its categories and attribute values, and blank optional texts become null', function (): void {
    $category = Category::factory()->create();
    $value = AttributeValue::factory()->create();

    $id = resolve(CreateProduct::class)->handle(productData([
        'name' => '  Balão azul ', 'barcode' => ' ', 'promoPrice' => brl(890), 'categoryIds' => [$category->id], 'attributeValueIds' => [$value->id],
    ]));

    $product = Product::query()->findOrFail($id);
    expect($product->name)->toBe('Balão azul')
        ->and($product->barcode)->toBeNull()
        ->and($product->promo_price_cents?->isEqualTo(brl(890)))->toBeTrue()
        ->and($product->categories->modelKeys())->toBe([$category->id])
        ->and($product->attributeValues->modelKeys())->toBe([$value->id]);
});

test('a product that breaks a rule of the catalog is refused and nothing is saved', function (array $fields, string $refusal): void {
    expect(fn (): string => resolve(CreateProduct::class)->handle(productData($fields)))->toThrow($refusal);
    assertDatabaseCount('products', 0);
})->with([
    'no name' => [['name' => ' '], TextIsBlank::class],
    'free' => [fn (): array => ['price' => brl(0)], PriceIsNotPositive::class],
    'free on promotion' => [fn (): array => ['promoPrice' => brl(0)], PriceIsNotPositive::class],
    'promotion at the same price' => [fn (): array => ['promoPrice' => brl(990)], PromoPriceIsNotLower::class],
    'slug with spaces' => [['slug' => 'balao azul'], SlugIsInvalid::class],
]);

test('the slug, SKU and barcode belong to one product, a deleted one included', function (string $field, bool $deleted): void {
    $existing = Product::factory()->create(['name' => 'O primeiro', 'slug' => 'um', 'sku' => 'UM', 'barcode' => '111']);
    if ($deleted) {
        $existing->delete();
    }

    expect(fn (): string => resolve(CreateProduct::class)->handle(productData([$field => $existing->getAttribute($field)])))
        ->toThrow(function (AlreadyInCatalog $refusal) use ($field, $deleted): void {
            expect([$refusal->field, $refusal->existingName, $refusal->existingIsDeleted])->toBe([$field, 'O primeiro', $deleted]);
        });
})->with(['slug', 'sku', 'barcode'])->with(['active' => false, 'deleted' => true]);

test('an update keeps its own slug and SKU, and replaces the categories', function (): void {
    $product = Product::factory()->create();
    $product->categories()->attach(Category::factory()->create());
    $new = Category::factory()->create();

    resolve(UpdateProduct::class)->handle($product->id, productData(['slug' => $product->slug, 'sku' => $product->sku, 'name' => 'Outro nome', 'categoryIds' => [$new->id]]));

    expect($product->refresh()->name)->toBe('Outro nome')
        ->and($product->categories->modelKeys())->toBe([$new->id]);
});

test('a copy keeps prices, categories and values, and leaves the barcode behind', function (): void {
    $product = Product::factory()->onPromotion(brl(50))->create(['barcode' => '789']);
    $product->categories()->attach($category = Category::factory()->create());
    $product->attributeValues()->attach($value = AttributeValue::factory()->create());

    $id = resolve(DuplicateProduct::class)->handle($product->id, new DuplicateProductData('Balão rosa', 'balao-rosa', 'BAL-RO'));

    $copy = Product::query()->findOrFail($id);
    expect($copy->sku)->toBe('BAL-RO')
        ->and($copy->barcode)->toBeNull()
        ->and($copy->price_cents->isEqualTo($product->price_cents))->toBeTrue()
        ->and($copy->promo_price_cents?->isEqualTo(brl(50)))->toBeTrue()
        ->and($copy->categories->modelKeys())->toBe([$category->id])
        ->and($copy->attributeValues->modelKeys())->toBe([$value->id]);
});

test('a deleted product goes to the trash and comes back', function (): void {
    $product = Product::factory()->create();

    resolve(DeleteProduct::class)->handle($product->id);
    expect($product->refresh()->trashed())->toBeTrue();

    resolve(RestoreProduct::class)->handle($product->id);
    expect($product->refresh()->trashed())->toBeFalse();
});

test('images are added up to the limit, reordered and deleted', function (): void {
    Storage::fake(config()->string('media-library.disk_name'));
    $product = Product::factory()->create();
    $add = resolve(AddProductImages::class);

    $add->handle($product->id, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
    [$first, $second] = imageNames($product);

    resolve(ReorderProductImages::class)->handle($product->id, [$second, $first]);
    expect(imageNames($product))->toBe([$second, $first]);

    resolve(DeleteProductImage::class)->handle($product->id, $second);
    expect(imageNames($product))->toBe([$first]);

    $tooMany = array_map(fn (int $number): UploadedFile => UploadedFile::fake()->image("{$number}.jpg"), range(1, Product::MAX_IMAGES));
    expect(fn () => $add->handle($product->id, $tooMany))->toThrow(TooManyImages::class);
    expect(imageNames($product))->toBe([$first]);
});
