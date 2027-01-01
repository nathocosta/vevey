<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Data;

use Spatie\LaravelData\Data;

final class OrderStepData extends Data
{
    public function __construct(
        public string $label,
        public ?string $at,
        public bool $isDone,
        public bool $isCurrent,
    ) {}
}
