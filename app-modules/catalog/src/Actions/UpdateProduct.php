<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Exceptions\AlreadyInCatalog;
use Vevey\Catalog\Exceptions\PriceIsNotPositive;
use Vevey\Catalog\Exceptions\PromoPriceIsNotLower;
use Vevey\Catalog\Models\Product;
use Vevey\Catalog\Support\ProductWriter;

/**
 * Changes a product, one in the trash included. Orders keep their own copy of what was bought, so nothing sold changes.
 */
final readonly class UpdateProduct
{
    public function __construct(private ProductWriter $writer) {}

    /**
     * @throws AlreadyInCatalog|PriceIsNotPositive|PromoPriceIsNotLower
     */
    public function handle(string $productId, SaveProductData $data): void
    {
        $this->writer->save(Product::withTrashed()->findOrFail($productId), $data);
    }
}
