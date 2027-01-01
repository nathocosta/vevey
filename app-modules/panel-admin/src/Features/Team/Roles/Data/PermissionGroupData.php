<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Data;

use Spatie\LaravelData\Data;

final class PermissionGroupData extends Data
{
    /**
     * @param  array<int, PermissionResourceData>  $resources
     */
    public function __construct(
        public string $label,
        public array $resources,
    ) {}
}
