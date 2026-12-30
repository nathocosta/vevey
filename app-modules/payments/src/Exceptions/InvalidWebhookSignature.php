<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;
use Vevey\Payments\Enums\PaymentProvider;

/**
 * A webhook whose signature does not match: it is not from the provider, and nothing of it is stored.
 */
final class InvalidWebhookSignature extends DomainException
{
    public function __construct(public readonly PaymentProvider $provider)
    {
        parent::__construct("Invalid webhook signature for provider {$provider->value}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['provider' => $this->provider->value];
    }
}
