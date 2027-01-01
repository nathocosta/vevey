<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Data;

use Spatie\LaravelData\Data;

final class CartLineData extends Data
{
    public function __construct(
        public string $productId,
        public string $slug,
        public string $name,
        public ?string $imageUrl,
        public ?string $color,
        public int $quantity,
        public int $unitPriceCents,
        public int $totalCents,
        public int $available,
        public bool $isForSale,
    ) {}
}
