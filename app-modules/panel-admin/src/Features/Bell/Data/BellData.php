<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Data;

use Spatie\LaravelData\Data;

final class BellData extends Data
{
    /**
     * @param  array<int, BellNotificationData>  $latest
     */
    public function __construct(
        public int $unread,
        public array $latest,
    ) {}
}
