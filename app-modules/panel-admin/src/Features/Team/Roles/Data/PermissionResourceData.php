<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Team\Roles\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;

final class PermissionResourceData extends Data
{
    /**
     * @param  array<int, OptionData>  $permissions
     */
    public function __construct(
        public string $label,
        public array $permissions,
    ) {}
}
