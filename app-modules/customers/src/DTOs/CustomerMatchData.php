<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

/**
 * A customer found by one of their contacts. `isRetired` flags a match on a contact no longer in use ("this was
 * Carla's old number"); the customer may also be deleted (`customer->deletedAt`).
 */
final readonly class CustomerMatchData
{
    public function __construct(
        public CustomerData $customer,
        public ContactData $contact,
        public bool $isRetired,
    ) {}
}
