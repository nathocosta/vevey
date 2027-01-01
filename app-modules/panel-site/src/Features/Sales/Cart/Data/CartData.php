<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Data;

use Spatie\LaravelData\Data;

final class CartData extends Data
{
    /**
     * @param  array<int, CartLineData>  $lines
     */
    public function __construct(
        public array $lines,
        public int $totalCents,
        public bool $canCheckOut,
    ) {}
}
