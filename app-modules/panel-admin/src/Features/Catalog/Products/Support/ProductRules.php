<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Support;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;
use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Models\Product;
use Vevey\Catalog\Support\CatalogSlug;

/**
 * The product form, the same to create and to edit. Whether a slug, SKU or barcode is taken is decided by the catalog's
 * actions, which also know who has it (CatalogRefusal).
 */
final class ProductRules
{
    /**
     * @return array<string, list<mixed>>
     */
    public static function all(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:' . CatalogSlug::PATTERN],
            'sku' => ['required', 'string', 'max:64'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'description' => ['nullable', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
            'price_cents' => ['required', 'integer', 'min:1', 'max:' . Product::MAX_PRICE_CENTS],
            'promo_price_cents' => ['nullable', 'integer', 'min:1', 'lt:price_cents'],
            'category_ids' => ['present', 'array', 'list'],
            'category_ids.*' => ['uuid', 'distinct', Rule::exists('categories', 'id')],
            'attribute_value_ids' => ['present', 'array', 'list'],
            'attribute_value_ids.*' => ['uuid', 'distinct', Rule::exists('attribute_values', 'id')],
        ];
    }

    public static function toDto(ValidatedInput $input): SaveProductData
    {
        /** @var array{name: string, slug: string, sku: string, barcode?: string|null, description?: string|null, is_active: bool, price_cents: int|string, promo_price_cents?: int|string|null, category_ids: list<string>, attribute_value_ids: list<string>} $data */
        $data = $input->all();

        return new SaveProductData(
            name: $data['name'],
            slug: $data['slug'],
            sku: $data['sku'],
            price: Money::ofMinor($data['price_cents'], MoneyCast::CURRENCY),
            promoPrice: isset($data['promo_price_cents']) ? Money::ofMinor($data['promo_price_cents'], MoneyCast::CURRENCY) : null,
            barcode: $data['barcode'] ?? null,
            description: $data['description'] ?? null,
            isActive: (bool) $data['is_active'],
            categoryIds: $data['category_ids'],
            attributeValueIds: $data['attribute_value_ids'],
        );
    }
}
