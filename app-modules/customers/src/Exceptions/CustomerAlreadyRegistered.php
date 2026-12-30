<?php

declare(strict_types=1);

namespace Vevey\Customers\Exceptions;

use DomainException;

/**
 * The CPF or the login email already belongs to a customer, deleted ones included: restore that customer instead of
 * registering a duplicate.
 */
final class CustomerAlreadyRegistered extends DomainException
{
    /**
     * @param  'cpf'|'email'  $field
     */
    public function __construct(
        public readonly string $field,
        public readonly string $existingCustomerId,
        public readonly bool $existingIsDeleted,
    ) {
        parent::__construct(sprintf('A customer with this %s is already registered (%s%s).', $field, $existingCustomerId, $existingIsDeleted ? ', deleted' : ''));
    }
}
