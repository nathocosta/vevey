<?php

declare(strict_types=1);

namespace Vevey\Payments\Tests\Support;

use Brick\Money\Money;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\WebhookNotificationData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Gateways\FakePaymentGateway;

/**
 * Passes every call to the fake provider; a test extends it to make one answer lie or fail.
 */
abstract class ForwardingGateway implements PaymentGateway
{
    public function __construct(protected readonly FakePaymentGateway $inner) {}

    public function provider(): PaymentProvider
    {
        return $this->inner->provider();
    }

    public function supportsIdempotency(): bool
    {
        return $this->inner->supportsIdempotency();
    }

    public function createCharge(ChargeRequestData $data): ProviderChargeData
    {
        return $this->inner->createCharge($data);
    }

    public function fetchCharge(string $providerId): ProviderChargeData
    {
        return $this->inner->fetchCharge($providerId);
    }

    public function refund(string $providerId, Money $amount, string $reference): string
    {
        return $this->inner->refund($providerId, $amount, $reference);
    }

    public function cancelCharge(string $providerId): void
    {
        $this->inner->cancelCharge($providerId);
    }

    public function parseWebhook(string $body, array $headers): WebhookNotificationData
    {
        return $this->inner->parseWebhook($body, $headers);
    }
}
