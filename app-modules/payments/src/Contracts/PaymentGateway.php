<?php

declare(strict_types=1);

namespace Vevey\Payments\Contracts;

use Brick\Money\Money;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\WebhookNotificationData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Exceptions\ChargeRefused;
use Vevey\Payments\Exceptions\InvalidWebhookPayload;
use Vevey\Payments\Exceptions\InvalidWebhookSignature;
use Vevey\Payments\Exceptions\RefundRefused;

/**
 * A payment provider (ADR 8): the contract lives here, each provider implements it in its own `integration-*` module
 * and binds it there. Golden rule: fetchCharge() is the only source of a status. What createCharge(), refund(),
 * cancelCharge() and webhooks say is never written as a status; a definitive refusal (ChargeRefused, RefundRefused) is
 * the one answer recorded without a query. Any other exception means "no answer": the call may or may not have reached
 * the provider, and the row stays pending until the provider says.
 */
interface PaymentGateway
{
    public function provider(): PaymentProvider;

    /**
     * Whether the provider treats our id as an idempotency key: createCharge() with the same `paymentId` returns the
     * charge it already opened, and refund() with the same reference returns the refund it already made (as the Pix API
     * of the Central Bank does, with `PUT /cob/{txid}` and `PUT /pix/{e2eid}/devolucao/{id}`). Only then are a charge
     * or a refund with no answer sent again; otherwise they wait for a person.
     */
    public function supportsIdempotency(): bool;

    /**
     * Opens the charge at the provider and returns its id, the Pix code and the expiry. Opening a charge never moves
     * money (decided 2026-12-30): a Pix is paid by the customer, and a card is confirmed by the customer in the browser,
     * never charged from the server. `paymentId` goes as the idempotency key where the provider supports it.
     *
     * @throws ChargeRefused when the provider answers that it will not open the charge
     */
    public function createCharge(ChargeRequestData $data): ProviderChargeData;

    /**
     * The charge as it stands at the provider now, refunds included.
     */
    public function fetchCharge(string $providerId): ProviderChargeData;

    /**
     * Asks the provider to give the amount back and returns the provider's id of the refund. `$reference` is our refund
     * id: an implementation must send it so that fetchCharge() reports it back in `ProviderRefundData::$reference`
     * (metadata, external id or idempotency key). That is how a refund the provider reports before this call returns is
     * matched to our row instead of being brought in a second time as a refund made outside the system. Where the
     * provider supports idempotency, the same reference must return the refund already made.
     *
     * @throws RefundRefused when the provider answers that it will not make the refund
     */
    public function refund(string $providerId, Money $amount, string $reference): string;

    /**
     * Asks the provider to stop accepting payment for an open charge. A provider without cancellation does nothing,
     * and the charge then simply expires.
     */
    public function cancelCharge(string $providerId): void;

    /**
     * Checks the webhook's signature and reads which event it is and which charge it is about.
     *
     * @param  array<string, list<string|null>>  $headers
     *
     * @throws InvalidWebhookSignature
     * @throws InvalidWebhookPayload when the body cannot be read
     */
    public function parseWebhook(string $body, array $headers): WebhookNotificationData;
}
