<?php

declare(strict_types=1);

namespace Vevey\Catalog\DTOs;

/**
 * What tells the copy apart from the product it came from.
 */
final readonly class DuplicateProductData
{
    public function __construct(
        public string $name,
        public string $slug,
        public string $sku,
    ) {}
}
