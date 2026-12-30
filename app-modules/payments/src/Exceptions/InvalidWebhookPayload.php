<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;
use Vevey\Payments\Enums\PaymentProvider;

/**
 * A signed webhook that cannot be read, or that does not say which event it is and which charge it is about. Stored, an
 * empty event id would swallow every later notice as a repetition, so nothing of it is stored.
 */
final class InvalidWebhookPayload extends DomainException
{
    public function __construct(public readonly PaymentProvider $provider, string $reason)
    {
        parent::__construct("Unreadable webhook from provider {$provider->value}: {$reason}.");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['provider' => $this->provider->value];
    }
}
