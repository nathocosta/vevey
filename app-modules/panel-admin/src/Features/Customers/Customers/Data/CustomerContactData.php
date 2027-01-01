<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Customers\Models\CustomerIdentity;

final class CustomerContactData extends Data
{
    public function __construct(
        public string $id,
        public OptionData $type,
        public string $value,
        public OptionData $source,
        public bool $isPrimary,
        public ?string $retiredAt,
    ) {}

    public static function fromModel(CustomerIdentity $identity): self
    {
        return new self(
            id: $identity->id,
            type: OptionData::fromEnum($identity->type),
            value: $identity->value,
            source: OptionData::fromEnum($identity->source),
            isPrimary: $identity->is_primary,
            retiredAt: $identity->retired_at?->toIso8601String(),
        );
    }
}
