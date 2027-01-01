<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\Models\Product;

final class RestoreProduct
{
    public function handle(string $productId): void
    {
        Product::onlyTrashed()->findOrFail($productId)->restore();
    }
}
