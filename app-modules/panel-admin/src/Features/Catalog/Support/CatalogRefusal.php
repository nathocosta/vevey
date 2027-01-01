<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Support;

use DomainException;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\AttributeValueRepeated;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Exceptions\CategoryInUse;
use Vevey\Catalog\Exceptions\CategoryNestingRefused;
use Vevey\Catalog\Exceptions\PriceIsNotPositive;
use Vevey\Catalog\Exceptions\PromoPriceIsNotLower;
use Vevey\Catalog\Exceptions\SlugIsInvalid;
use Vevey\Catalog\Exceptions\TooManyImages;

/**
 * What the catalog refused, said to the person on the field they can fix.
 */
final class CatalogRefusal
{
    private const int NAMES_SHOWN = 5;

    /**
     * @return array<string, string>
     */
    public static function errors(DomainException $refusal): array
    {
        return match (true) {
            $refusal instanceof AlreadyInCatalog => [$refusal->field => __('panel-admin::catalog.errors.' . ($refusal->existingIsDeleted ? 'taken_by_deleted' : 'taken'), ['name' => $refusal->existingName])],
            $refusal instanceof PriceIsNotPositive => [$refusal->field => __('panel-admin::catalog.errors.price_not_positive')],
            $refusal instanceof PromoPriceIsNotLower => ['promo_price_cents' => __('panel-admin::catalog.errors.promo_not_lower')],
            $refusal instanceof SlugIsInvalid => ['slug' => __('panel-admin::catalog.errors.slug')],
            $refusal instanceof CategoryNestingRefused => ['parent_id' => __('panel-admin::catalog.categories.parent_help')],
            $refusal instanceof AttributeValueRepeated => ['values' => __('panel-admin::catalog.errors.value_repeated', ['slug' => $refusal->slug])],
            $refusal instanceof AttributeValuesInUse => ['values' => __('panel-admin::catalog.in_use.attribute_values', ['values' => self::usage($refusal)])],
            $refusal instanceof TooManyImages => ['images' => __('panel-admin::catalog.errors.too_many_images', ['max' => $refusal->max])],
            default => throw $refusal,
        };
    }

    public static function categoryInUse(CategoryInUse $refusal): string
    {
        $usage = [];

        if ($refusal->productsCount > 0) {
            $usage[] = self::text('category_products', $refusal->products, $refusal->productsCount);
        }

        if ($refusal->subcategoriesCount > 0) {
            $usage[] = self::text('category_children', $refusal->subcategories, $refusal->subcategoriesCount);
        }

        return __('panel-admin::catalog.in_use.category', ['name' => $refusal->name, 'usage' => implode('; ', $usage)]);
    }

    public static function attributeInUse(AttributeValuesInUse $refusal): string
    {
        return __('panel-admin::catalog.in_use.attribute', ['name' => $refusal->attribute, 'values' => self::usage($refusal)]);
    }

    private static function usage(AttributeValuesInUse $refusal): string
    {
        return implode(', ', array_map(
            static fn (string|int $value, int $count): string => __('panel-admin::catalog.in_use.value_usage', ['value' => $value, 'count' => $count]),
            array_keys($refusal->productsByValue),
            $refusal->productsByValue,
        ));
    }

    /**
     * @param  list<string>  $names
     */
    private static function text(string $key, array $names, int $count): string
    {
        return __("panel-admin::catalog.in_use.{$key}", ['count' => $count, 'names' => self::names($names, $count)]);
    }

    /**
     * @param  list<string>  $names
     */
    private static function names(array $names, int $count): string
    {
        $shown = array_slice($names, 0, self::NAMES_SHOWN);
        $list = implode(', ', $shown);

        return $count > count($shown) ? __('panel-admin::catalog.in_use.and_more', ['names' => $list, 'count' => $count - count($shown)]) : $list;
    }
}
