<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Home\Data;

use App\Enums\Tone;
use Spatie\LaravelData\Data;

final class HomeCardData extends Data
{
    public function __construct(
        public string $label,
        public int $count,
        public string $hint,
        public Tone $tone,
        public string $href,
    ) {}
}
