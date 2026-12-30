<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Filament\Resources\StockLevels\Actions;

use Filament\Forms\Components\Select;
use Vevey\Catalog\Models\Product;

/**
 * Product picker for the lines of a receipt or a count, showing "SKU — name". A product appears once per operation.
 */
final class ProductSelect
{
    public static function make(): Select
    {
        return Select::make('product_id')
            ->label(__('panel-admin::inventory.fields.product'))
            ->options(fn (): array => Product::query()
                ->orderBy('name')
                ->get(['id', 'sku', 'name'])
                ->mapWithKeys(fn (Product $product): array => [$product->id => "{$product->sku} — {$product->name}"])
                ->all())
            ->searchable()
            ->required()
            ->distinct();
    }
}
