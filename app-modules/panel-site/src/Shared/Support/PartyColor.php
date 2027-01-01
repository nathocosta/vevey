<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Illuminate\Support\Str;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;

/**
 * The attribute the store is browsed by. The catalog treats Cor like any other attribute (ADR 6): only this panel gives it a
 * meaning, by its slug.
 */
final class PartyColor
{
    public const string ATTRIBUTE = 'cor';

    /**
     * The color of a product whose attributes are loaded, or null for one without a color, like the sweets.
     */
    public static function of(Product $product): ?AttributeValue
    {
        return $product->attributeValues->first(static fn (AttributeValue $value): bool => $value->attribute->slug === self::ATTRIBUTE);
    }

    /**
     * The color kept in the snapshot of an order line, as the slug the screen knows.
     *
     * @param  array<string, mixed>|null  $snapshot
     */
    public static function ofSnapshot(?array $snapshot): ?string
    {
        /** @var list<array{attribute: string, value: string}> $attributes */
        $attributes = $snapshot['attributes'] ?? [];
        $color = array_find($attributes, static fn (array $attribute): bool => Str::slug($attribute['attribute']) === self::ATTRIBUTE);

        return $color === null ? null : Str::slug($color['value']);
    }
}
