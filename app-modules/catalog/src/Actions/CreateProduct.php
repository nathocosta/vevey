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
 * Adds a product to the catalog with its categories and attribute values. Images come later, through AddProductImages.
 */
final readonly class CreateProduct
{
    public function __construct(private ProductWriter $writer) {}

    /**
     * @return string the id of the new product
     *
     * @throws AlreadyInCatalog|PriceIsNotPositive|PromoPriceIsNotLower
     */
    public function handle(SaveProductData $data): string
    {
        return $this->writer->save(new Product, $data)->id;
    }
}
