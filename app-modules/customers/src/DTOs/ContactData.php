<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Carbon\CarbonImmutable;
use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Models\CustomerIdentity;

/**
 * A customer contact as another module sees it; `value` is normalized (E.164 phone, lower case email).
 */
final readonly class ContactData
{
    public function __construct(
        public string $id,
        public ContactType $type,
        public string $value,
        public ContactSource $source,
        public bool $isPrimary,
        public ?CarbonImmutable $verifiedAt,
        public ?CarbonImmutable $retiredAt,
    ) {}

    public static function fromModel(CustomerIdentity $identity): self
    {
        return new self(
            id: $identity->id,
            type: $identity->type,
            value: $identity->value,
            source: $identity->source,
            isPrimary: $identity->is_primary,
            verifiedAt: $identity->verified_at?->toImmutable(),
            retiredAt: $identity->retired_at?->toImmutable(),
        );
    }
}
