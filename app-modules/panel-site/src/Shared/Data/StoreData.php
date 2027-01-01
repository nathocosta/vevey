<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Data;

use Spatie\LaravelData\Data;

/**
 * What the header and the footer show on every page.
 */
final class StoreData extends Data
{
    /**
     * @param  array<int, StoreCategoryData>  $categories
     */
    public function __construct(
        public array $categories,
        public int $cartCount,
        public ?string $customerName,
        public int $minutesToPay,
    ) {}
}
