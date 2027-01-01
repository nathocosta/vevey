<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Data;

use Spatie\LaravelData\Data;

/**
 * The same thing in another color. Every color is a product of its own (ADR 6), so this is a link and not a choice.
 */
final class ColorSiblingData extends Data
{
    public function __construct(
        public string $productSlug,
        public string $color,
        public string $colorName,
    ) {}
}
