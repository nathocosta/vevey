<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Tests\Support;

use Illuminate\Support\Str;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Tests\Support\Stock;

/**
 * Products as the store finds them: for sale, in stock and with their attributes.
 */
final class Shelf
{
    /**
     * @param  array<string, string>  $attributes  value by attribute name, like ['Cor' => 'Azul']
     * @param  array<string, mixed>  $fields
     */
    public static function product(string $name, array $attributes = [], int $stock = 10, array $fields = []): Product
    {
        $product = Product::factory()->create([
            'name' => $name,
            'slug' => Str::slug($name),
            'price_cents' => brl(1000),
            'promo_price_cents' => null,
            'is_active' => true,
            ...$fields,
        ]);

        foreach ($attributes as $attribute => $value) {
            $product->attributeValues()->attach(self::value($attribute, $value));
        }

        if ($stock > 0) {
            Stock::receive($product->id, $stock);
        }

        return $product;
    }

    private static function value(string $attribute, string $value): AttributeValue
    {
        $parent = Attribute::query()->firstOrCreate(['slug' => Str::slug($attribute)], ['name' => $attribute]);

        return $parent->values()->firstOrCreate(['slug' => Str::slug($value)], ['value' => $value]);
    }
}
