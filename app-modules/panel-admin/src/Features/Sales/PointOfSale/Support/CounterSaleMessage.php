<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Support;

use DomainException;
use Illuminate\Support\Str;
use Vevey\Catalog\Models\Product;
use Vevey\Orders\Exceptions\ProductsUnavailable;

/**
 * Why a counter sale was not recorded, for the person at the counter.
 */
final class CounterSaleMessage
{
    public static function for(DomainException $refusal): string
    {
        if (! $refusal instanceof ProductsUnavailable) {
            return __('panel-admin::orders.pos.refused_body');
        }

        $names = Product::withTrashed()->whereKey(array_filter($refusal->productIds, Str::isUuid(...)))->orderBy('name')->pluck('name');

        return $names->isEmpty()
            ? __('panel-admin::orders.pos.refused_body')
            : __('panel-admin::orders.pos.not_for_sale', ['products' => $names->implode(', ')]);
    }
}
