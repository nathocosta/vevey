<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\InvalidContact;

/**
 * A phone or e-mail the customers module accepts, so the store accepts exactly what the actions accept.
 */
final readonly class ContactRule implements ValidationRule
{
    public function __construct(private ContactType $type) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        try {
            $this->type->normalize($value);
        } catch (InvalidContact) {
            $fail(__("panel-site::account.invalid_{$this->type->value}"));
        }
    }
}
