<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\ContactSource;
use Vevey\Customers\Enums\ContactType;

/**
 * A contact to add to an existing customer, as typed: the action normalizes it.
 */
final readonly class AddContactData
{
    public function __construct(
        public string $customerId,
        public ContactType $type,
        public string $value,
        public ContactSource $source,
        public bool $makePrimary = false,
    ) {}
}
