<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Customers\Customers\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\InvalidContact;

/**
 * A value the customers module accepts for its type of contact, so the panel accepts exactly what the actions accept.
 */
final readonly class ContactRule implements ValidationRule
{
    public function __construct(private ?ContactType $type) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->type instanceof ContactType || ! is_string($value)) {
            return;
        }

        try {
            $this->type->normalize($value);
        } catch (InvalidContact) {
            $fail(CustomerRefusal::invalidContact($this->type));
        }
    }
}
