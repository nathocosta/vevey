<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Data;

use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;

final class ProductForSaleData extends Data
{
    public function __construct(
        public string $id,
        public string $sku,
        public ?string $barcode,
        public string $name,
        public int $priceCents,
    ) {}

    public static function fromModel(Product $product): self
    {
        return new self($product->id, $product->sku, $product->barcode, $product->name, $product->sale_price->getMinorAmount()->toInt());
    }
}
