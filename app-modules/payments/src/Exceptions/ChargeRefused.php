<?php

declare(strict_types=1);

namespace Vevey\Payments\Exceptions;

use DomainException;
use Vevey\Payments\Enums\PaymentProvider;

/**
 * The provider answered that it will not open the charge (a blocked card, invalid data). Unlike a timeout this is an
 * answer: the charge is recorded failed.
 */
final class ChargeRefused extends DomainException
{
    public function __construct(public readonly PaymentProvider $provider, public readonly string $reason)
    {
        parent::__construct("The provider {$provider->value} refused the charge: {$reason}");
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['provider' => $this->provider->value, 'reason' => $this->reason];
    }
}
