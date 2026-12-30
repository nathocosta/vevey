<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use Vevey\Customers\Enums\ContactSource;

/**
 * A new customer, with or without store login. `email` is the login email; it is also added as an email contact so the
 * staff finds the customer by it. Without a password the customer activates the account later.
 */
final readonly class RegisterCustomerData
{
    /**
     * @param  list<ContactItemData>  $contacts
     */
    public function __construct(
        public string $name,
        public ContactSource $source,
        public ?string $cpf = null,
        public ?string $email = null,
        public ?string $password = null,
        public array $contacts = [],
    ) {}
}
