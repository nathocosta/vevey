<?php

declare(strict_types=1);

use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Vevey\Catalog\Models\AttributeValue;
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
function productForm(array $fields = []): array
{
    return [
        'name' => 'Balão metalizado 9" azul',
        'slug' => 'balao-metalizado-9-azul',
        'sku' => 'BAL-MET-9-AZ',
        'barcode' => '',
        'description' => '',
        'is_active' => true,
        'price_cents' => 1250,
        'promo_price_cents' => null,
        'category_ids' => [],
        'attribute_value_ids' => [],
        ...$fields,
    ];
}

/**
 * @param  array<string, string>  $filters
 * @return list<string>
 */
function listedProducts(array $filters = []): array
{
    return array_column(get(route('admin.products.index', ['filter' => $filters]))->assertOk()->inertiaProps('page.rows'), 'id');
}

test('counter staff list the products and change nothing', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $products = Product::factory()->count(2)->create();

    expect(listedProducts())->toEqualCanonicalizing($products->modelKeys());
    get(route('admin.products.index'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('can', [
        'create' => false, 'update' => false, 'duplicate' => false, 'delete' => false, 'deleteMany' => false, 'restore' => false, 'restoreMany' => false,
    ]));
    get(route('admin.products.create'))->assertForbidden();
    get(route('admin.products.edit', $products[0]))->assertForbidden();
    post(route('admin.products.store'), productForm());
    post(route('admin.products.trash.store'), ['ids' => $products->modelKeys()]);

    expect(Product::query()->count())->toBe(2);
});

test('the owner creates a product and goes on to send its images', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $category = Category::factory()->create();
    $blue = AttributeValue::factory()->create();

    $response = post(route('admin.products.store'), productForm(['promo_price_cents' => 990, 'category_ids' => [$category->id], 'attribute_value_ids' => [$blue->id]]));

    $product = Product::query()->where('sku', 'BAL-MET-9-AZ')->sole();
    $response->assertRedirect(route('admin.products.edit', $product));
    expect($product->price_cents)->toEqual(brl(1250))
        ->and($product->promo_price_cents)->toEqual(brl(990))
        ->and($product->barcode)->toBeNull()
        ->and($product->categories->modelKeys())->toBe([$category->id])
        ->and($product->attributeValues->modelKeys())->toBe([$blue->id]);
});

test('what cannot be a product is refused on its field', function (array $fields, string $field): void {
    actingAs(staffWithRole(Roles::Admin));
    Product::factory()->create(['sku' => 'TAKEN', 'slug' => 'taken', 'barcode' => '789']);

    post(route('admin.products.store'), productForm($fields))->assertSessionHasErrors($field);

    expect(Product::query()->count())->toBe(1);
})->with([
    'promotional price not lower' => [['promo_price_cents' => 1250], 'promo_price_cents'],
    'free' => [['price_cents' => 0], 'price_cents'],
    'above the limit' => [['price_cents' => Product::MAX_PRICE_CENTS + 1], 'price_cents'],
    'no price' => [['price_cents' => null], 'price_cents'],
    'SKU taken' => [['sku' => 'TAKEN'], 'sku'],
    'slug taken' => [['slug' => 'taken'], 'slug'],
    'barcode taken' => [['barcode' => '789'], 'barcode'],
    'slug with spaces' => [['slug' => 'Balão azul'], 'slug'],
]);

test('the edit page brings the stored values and saves them back', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $product = Product::factory()->create(['price_cents' => brl(1250), 'promo_price_cents' => null]);

    get(route('admin.products.edit', $product))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->where('product.priceCents', 1250)
        ->where('product.promoPriceCents', null)
        ->where('maxImages', Product::MAX_IMAGES));
    put(route('admin.products.update', $product), productForm(['promo_price_cents' => 1199]))->assertSessionHasNoErrors()->assertInertiaFlash('toast.tone', 'success');

    expect($product->fresh()?->promo_price_cents)->toEqual(brl(1199));
});

test('duplicating copies prices, categories and attributes under a new SKU', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $category = Category::factory()->create();
    $blue = AttributeValue::factory()->create();
    $original = Product::factory()->create(['price_cents' => brl(1250), 'barcode' => '7891234567895', 'sku' => 'BAL-MET-9-AZ']);
    $original->categories()->attach($category);
    $original->attributeValues()->attach($blue);
    $copyAs = fn (string $sku): TestResponse => post(route('admin.products.copies.store', $original), ['name' => 'Rosa', 'slug' => 'rosa', 'sku' => $sku]);

    $copyAs('BAL-MET-9-AZ')->assertSessionHasErrors('sku');
    $copyAs('BAL-MET-9-RS')->assertSessionHasNoErrors();

    $copy = Product::query()->where('sku', 'BAL-MET-9-RS')->sole();
    expect($copy->price_cents)->toEqual(brl(1250))
        ->and($copy->barcode)->toBeNull()
        ->and($copy->categories->modelKeys())->toBe([$category->id])
        ->and($copy->attributeValues->modelKeys())->toBe([$blue->id]);
});

test('deleted products stay in the database and come back', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $ids = Product::factory()->count(2)->create()->modelKeys();

    post(route('admin.products.trash.store'), ['ids' => $ids])->assertSessionHasNoErrors();
    expect(Product::query()->count())->toBe(0)
        ->and(Product::withTrashed()->count())->toBe(2);

    get(route('admin.products.edit', $ids[0]))->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('product.isDeleted', true));
    delete(route('admin.products.trash.destroy'), ['ids' => $ids])->assertSessionHasNoErrors();
    expect(Product::query()->count())->toBe(2);
});

test('the list searches by name, or by SKU and barcode exactly', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $balloon = Product::factory()->create(['name' => 'Balão metalizado azul', 'sku' => 'BAL-MET-9-AZ', 'barcode' => '7891234567895']);
    $cake = Product::factory()->create(['name' => 'Bolo de chocolate', 'sku' => 'BOLO-CHOC-1KG', 'barcode' => null]);

    expect(listedProducts(['search' => 'Bolo']))->toBe([$cake->id])
        ->and(listedProducts(['search' => 'bal-met-9-az']))->toBe([$balloon->id])
        ->and(listedProducts(['search' => '7891234567895']))->toBe([$balloon->id]);
});

test('a typo is forgiven among what the filters left', function (): void {
    actingAs(staffWithRole(Roles::Attendant));
    $active = Product::factory()->create(['name' => 'Brigadeiro', 'is_active' => true]);
    Product::factory()->create(['name' => 'Brigadero', 'is_active' => false]);

    expect(listedProducts(['search' => 'brigadero', 'is_active' => '1']))->toBe([$active->id]);
})->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'Postgres only.');

test('the list filters by category, active and trashed', function (): void {
    actingAs(staffWithRole(Roles::Admin));
    $cakes = Category::factory()->create();
    $cake = Product::factory()->create();
    $cake->categories()->attach($cakes);
    $inactive = Product::factory()->inactive()->create();
    $trashed = Product::factory()->create();
    $trashed->delete();

    expect(listedProducts(['category' => $cakes->id]))->toBe([$cake->id])
        ->and(listedProducts(['is_active' => '0']))->toBe([$inactive->id])
        ->and(listedProducts(['is_active' => '1']))->toBe([$cake->id])
        ->and(listedProducts(['trashed' => 'only']))->toBe([$trashed->id])
        ->and(listedProducts(['trashed' => 'with']))->toHaveCount(3);
});

test('images are sent, put in order and deleted', function (): void {
    Storage::fake(config()->string('media-library.disk_name'));
    actingAs(staffWithRole(Roles::Admin));
    $product = Product::factory()->create();
    $shown = fn (): array => array_column(get(route('admin.products.edit', $product))->inertiaProps('images'), 'id');

    post(route('admin.products.images.store', $product), ['images' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.jpg')]])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.tone', 'success');
    [$first, $second] = $shown();
    patch(route('admin.products.images.update', $product), ['ids' => [$second, $first]])->assertSessionHasNoErrors();
    expect($shown())->toBe([$second, $first]);

    delete(route('admin.products.images.destroy', [$product, $second]));
    expect($shown())->toBe([$first]);
});

test('what is not an image, or is one too many, is refused', function (): void {
    Storage::fake(config()->string('media-library.disk_name'));
    actingAs(staffWithRole(Roles::Admin));
    $product = Product::factory()->create();
    $send = fn (array $files): TestResponse => post(route('admin.products.images.store', $product), ['images' => $files]);

    $send([UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('images.0');
    $send([UploadedFile::fake()->image('a.png')->size(6000)])->assertSessionHasErrors('images.0');
    $send([UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
    $send(array_map(fn (int $number): File => UploadedFile::fake()->image("{$number}.png"), range(1, Product::MAX_IMAGES)))->assertSessionHasErrors('images');

    expect($product->refresh()->getMedia(Product::IMAGES_COLLECTION))->toHaveCount(1);
});
