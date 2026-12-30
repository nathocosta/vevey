<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

/**
 * The customer data the staff may change: the name and the CPF (blank removes it). The login email belongs to the
 * customer and is not changed here.
 */
final readonly class UpdateCustomerData
{
    public function __construct(
        public string $customerId,
        public string $name,
        public ?string $cpf = null,
    ) {}
}
