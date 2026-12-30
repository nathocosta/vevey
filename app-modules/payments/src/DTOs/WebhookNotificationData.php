<?php

declare(strict_types=1);

namespace Vevey\Payments\DTOs;

/**
 * A webhook after its signature was checked: which event, about which charge. It never carries a status to apply.
 */
final readonly class WebhookNotificationData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $eventId,
        public string $providerChargeId,
        public string $type,
        public array $payload,
    ) {}
}
