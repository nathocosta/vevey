<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

use Carbon\CarbonImmutable;
use Vevey\Payments\Enums\ProviderChargeStatus;

/**
 * A charge as the provider reports it, translated by the gateway adapter. Only the answer to fetchCharge() ever
 * decides a status; the answer to createCharge() gives the id, the Pix code and the expiry.
 */
final readonly class ProviderChargeData
{
    /**
     * @param  list<ProviderRefundData>  $refunds
     */
    public function __construct(
        public string $providerId,
        public ProviderChargeStatus $status,
        public ?string $pixCode = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?CarbonImmutable $paidAt = null,
        public array $refunds = [],
    ) {}
}
