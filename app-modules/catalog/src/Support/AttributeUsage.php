<?php

declare(strict_types=1);

namespace Vevey\Catalog\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Vevey\Catalog\Exceptions\AttributeValuesInUse;
use Vevey\Catalog\Models\Attribute;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;

final class AttributeUsage
{
    /**
     * A product in the trash still holds its values and can come back.
     *
     * @param  list<string>|null  $valueIds  only these values, or all of them
     *
     * @throws AttributeValuesInUse
     */
    public static function assertUnused(Attribute $attribute, ?array $valueIds = null): void
    {
        /** @param Builder<Product> $products */
        $withTrashed = static fn (Builder $products): Builder => $products->withoutGlobalScope(SoftDeletingScope::class);

        $inUse = $attribute->values()
            ->when($valueIds !== null, fn ($values) => $values->whereKey($valueIds))
            ->whereHas('products', $withTrashed)
            ->withCount(['products' => $withTrashed])
            ->orderBy('value')
            ->get()
            ->mapWithKeys(fn (AttributeValue $value): array => [$value->value => (int) $value->getAttribute('products_count')])
            ->all();

        throw_if($inUse !== [], AttributeValuesInUse::class, $attribute->name, $inUse);
    }
}
