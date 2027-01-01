<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\Models\Product;

/**
 * Sends a product to the trash: it leaves the store and the counter, and its orders and stock history stay. Products are
 * never deleted for good (ADR section 2, decision 6).
 */
final class DeleteProduct
{
    public function handle(string $productId): void
    {
        Product::query()->findOrFail($productId)->delete();
    }
}
