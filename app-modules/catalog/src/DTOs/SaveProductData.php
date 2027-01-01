<?php

declare(strict_types=1);

namespace Vevey\Catalog\DTOs;

use Brick\Money\Money;

/**
 * Everything people set on a product, except its images.
 */
final readonly class SaveProductData
{
    /**
     * @param  list<string>  $categoryIds
     * @param  list<string>  $attributeValueIds
     */
    public function __construct(
        public string $name,
        public string $slug,
        public string $sku,
        public Money $price,
        public ?Money $promoPrice = null,
        public ?string $barcode = null,
        public ?string $description = null,
        public bool $isActive = true,
        public array $categoryIds = [],
        public array $attributeValueIds = [],
    ) {}
}
