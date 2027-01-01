<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;

/**
 * An attribute the list can be narrowed by. Each option carries the value it has in the address, `attribute:value`.
 */
final class FacetData extends Data
{
    /**
     * @param  array<int, OptionData>  $options
     */
    public function __construct(
        public string $slug,
        public string $name,
        public array $options,
    ) {}
}
