<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * A valid CPF. Whether another customer has it is decided by the customers module's actions.
 */
final readonly class CpfRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        try {
            ContactNormalizer::cpf($value);
        } catch (InvalidCpf) {
            $fail(__('panel-admin::customers.errors.invalid_cpf'));
        }
    }
}
