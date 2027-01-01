<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use App\Support\DomainText;
use Brick\Money\Money;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\PriceIsNotPositive;
use Vevey\Catalog\Exceptions\PromoPriceIsNotLower;
use Vevey\Catalog\Models\Product;

/**
 * The rules every write of a product follows. Internal to the module: callers use the Actions.
 */
final class ProductWriter
{
    public const int SKU_MAX = 64;

    /**
     * @throws AlreadyInCatalog when the slug, SKU or barcode belongs to another product, deleted ones included
     * @throws PriceIsNotPositive|PromoPriceIsNotLower
     */
    public function save(Product $product, SaveProductData $data): Product
    {
        $this->assertPrices($data->price, $data->promoPrice);

        $product->fill([
            'name' => DomainText::required('name', $data->name),
            'slug' => CatalogSlug::from($data->slug),
            'sku' => DomainText::required('sku', $data->sku, self::SKU_MAX),
            'barcode' => DomainText::optional('barcode', $data->barcode, self::SKU_MAX),
            'description' => DomainText::optional('description', $data->description, 65_535),
            'price_cents' => $data->price,
            'promo_price_cents' => $data->promoPrice,
            'is_active' => $data->isActive,
        ]);

        return $this->unlessTaken($product, static function () use ($product, $data): Product {
            $product->save();
            $product->categories()->sync($data->categoryIds);
            $product->attributeValues()->sync($data->attributeValueIds);

            return $product;
        });
    }

    /**
     * Two writes at the same moment may both pass the check; the unique index decides, and the loser gets the same refusal.
     *
     * @param  Closure(): Product  $write
     *
     * @throws AlreadyInCatalog
     */
    private function unlessTaken(Product $product, Closure $write): Product
    {
        $this->assertAvailable($product);

        try {
            return DB::transaction($write);
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            $this->assertAvailable($product);

            throw $uniqueConstraintViolationException;
        }
    }

    private function assertAvailable(Product $product): void
    {
        foreach (['slug', 'sku', 'barcode'] as $field) {
            $value = $product->getAttribute($field);
            $existing = is_string($value)
                ? Product::withTrashed()->where($field, $value)->whereKeyNot($product->getKey())->first()
                : null;

            if ($existing instanceof Product) {
                throw new AlreadyInCatalog($field, $value, $existing->name, $existing->trashed());
            }
        }
    }

    private function assertPrices(Money $price, ?Money $promoPrice): void
    {
        throw_unless($price->isPositive(), PriceIsNotPositive::class, 'price');

        if (! $promoPrice instanceof Money) {
            return;
        }

        throw_unless($promoPrice->isPositive(), PriceIsNotPositive::class, 'promo_price');
        throw_unless($promoPrice->isLessThan($price), PromoPriceIsNotLower::class, $price, $promoPrice);
    }
}
