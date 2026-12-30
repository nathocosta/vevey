<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\ContactType;

/**
 * A contact given when registering a customer, as typed: the action normalizes it.
 */
final readonly class ContactItemData
{
    public function __construct(
        public ContactType $type,
        public string $value,
    ) {}
}
