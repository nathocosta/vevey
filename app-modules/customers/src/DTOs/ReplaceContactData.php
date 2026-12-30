<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\ContactSource;

/**
 * The new value of a contact that changed (a new phone number): the old identity is retired, a new one of the same
 * type takes its place.
 */
final readonly class ReplaceContactData
{
    public function __construct(
        public string $identityId,
        public string $value,
        public ContactSource $source,
    ) {}
}
