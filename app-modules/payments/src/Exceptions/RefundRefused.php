<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;
use Vevey\Payments\Enums\PaymentProvider;

/**
 * The provider answered that it will not make the refund (no balance, a closed card). Unlike a timeout this is an
 * answer: the refund is recorded failed and its amount can be refunded again.
 */
final class RefundRefused extends DomainException
{
    public function __construct(public readonly PaymentProvider $provider, public readonly string $reason)
    {
        parent::__construct("The provider {$provider->value} refused the refund: {$reason}");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['provider' => $this->provider->value, 'reason' => $this->reason];
    }
}
