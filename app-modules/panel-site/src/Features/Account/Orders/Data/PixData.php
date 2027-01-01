<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Data;

use Spatie\LaravelData\Data;

/**
 * The Pix to pay now. Without a code the provider has not answered yet: the screen says so and asks again (ADR 1).
 */
final class PixData extends Data
{
    public function __construct(
        public ?string $code,
        public ?string $expiresAt,
    ) {}
}
