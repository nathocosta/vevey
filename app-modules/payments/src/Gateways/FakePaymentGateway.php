<?php

declare(strict_types=1);

namespace Vevey\Payments\Gateways;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;
use RuntimeException;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\DTOs\ChargeRequestData;
use Vevey\Payments\DTOs\ProviderChargeData;
use Vevey\Payments\DTOs\ProviderRefundData;
use Vevey\Payments\DTOs\WebhookNotificationData;
use Vevey\Payments\Enums\PaymentProvider;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\ProviderChargeStatus;
use Vevey\Payments\Exceptions\InvalidWebhookPayload;
use Vevey\Payments\Exceptions\InvalidWebhookSignature;

/**
 * A provider that lives in the cache, for development and tests while no real provider is chosen (decided 2026-12-20).
 * Bound only outside production. It behaves like a provider: a charge stays pending until someone pays it
 * (markAsPaid(), or `payments:fake-pay` in development), a pending charge past its expiry reports expired, refunds
 * succeed at once unless held, and webhooks are signed with the app key. It is idempotent like the Pix API of the
 * Central Bank: the same payment id opens one charge, the same reference makes one refund.
 *
 * @phpstan-type FakeRefund array{id: string, amount: int, status: string, reference: string, refunded_at: string|null}
 * @phpstan-type FakeCharge array{status: string, amount: int, pix_code: string|null, expires_at: string|null, paid_at: string|null, refunds: list<FakeRefund>}
 */
final readonly class FakePaymentGateway implements PaymentGateway
{
    public const string SIGNATURE_HEADER = 'x-fake-signature';

    private const string PREFIX = 'payments:fake:';

    private const int TTL_SECONDS = 7 * 24 * 3600;

    public function __construct(private Repository $cache) {}

    public function provider(): PaymentProvider
    {
        return PaymentProvider::Fake;
    }

    public function supportsIdempotency(): bool
    {
        return true;
    }

    public function createCharge(ChargeRequestData $data): ProviderChargeData
    {
        $opened = $this->cache->get(self::PREFIX . 'ref:' . $data->paymentId);

        if (is_string($opened)) {
            return $this->fetchCharge($opened);
        }

        $providerId = 'fake_ch_' . Str::lower((string) Str::ulid());
        $this->cache->put(self::PREFIX . 'ref:' . $data->paymentId, $providerId, self::TTL_SECONDS);
        $amount = $data->amount->getMinorAmount()->toInt();

        $this->put($providerId, [
            'status' => ProviderChargeStatus::Pending->value,
            'amount' => $amount,
            'pix_code' => $data->method->isPix() ? "00020126FAKEPIX{$providerId}5204000053039865406{$amount}6304FAKE" : null,
            'expires_at' => $data->expiresAt?->toIso8601String(),
            'paid_at' => null,
            'refunds' => [],
        ]);

        return $this->fetchCharge($providerId);
    }

    public function fetchCharge(string $providerId): ProviderChargeData
    {
        $charge = $this->get($providerId);
        $status = ProviderChargeStatus::from($charge['status']);
        $expiresAt = $charge['expires_at'] === null ? null : CarbonImmutable::parse($charge['expires_at']);

        if ($status->isPending() && $expiresAt?->isPast() === true) {
            $status = ProviderChargeStatus::Expired;
        }

        return new ProviderChargeData(
            providerId: $providerId,
            status: $status,
            pixCode: $charge['pix_code'],
            expiresAt: $expiresAt,
            paidAt: $charge['paid_at'] === null ? null : CarbonImmutable::parse($charge['paid_at']),
            refunds: array_map(fn (array $refund): ProviderRefundData => new ProviderRefundData(
                providerRefundId: $refund['id'],
                amount: Money::ofMinor($refund['amount'], MoneyCast::CURRENCY),
                status: PaymentRefundStatus::from($refund['status']),
                reference: $refund['reference'],
                refundedAt: $refund['refunded_at'] === null ? null : CarbonImmutable::parse($refund['refunded_at']),
            ), $charge['refunds']),
        );
    }

    public function refund(string $providerId, Money $amount, string $reference): string
    {
        $charge = $this->get($providerId);

        throw_unless(ProviderChargeStatus::from($charge['status'])->isPaid(), RuntimeException::class, "Fake charge {$providerId} is not paid.");

        foreach ($charge['refunds'] as $refund) {
            if ($refund['reference'] === $reference) {
                return $refund['id'];
            }
        }

        $held = $this->cache->get(self::PREFIX . 'hold_refunds', false) === true;
        $refundId = 'fake_rf_' . Str::lower((string) Str::ulid());
        $charge['refunds'][] = [
            'id' => $refundId,
            'amount' => $amount->getMinorAmount()->toInt(),
            'status' => ($held ? PaymentRefundStatus::Pending : PaymentRefundStatus::Succeeded)->value,
            'reference' => $reference,
            'refunded_at' => $held ? null : CarbonImmutable::now()->toIso8601String(),
        ];
        $this->put($providerId, $charge);

        return $refundId;
    }

    public function cancelCharge(string $providerId): void
    {
        $this->setStatus($providerId, ProviderChargeStatus::Cancelled, onlyIfPending: true);
    }

    public function parseWebhook(string $body, array $headers): WebhookNotificationData
    {
        $signature = $headers[self::SIGNATURE_HEADER][0] ?? '';

        if (! hash_equals($this->sign($body), $signature)) {
            throw new InvalidWebhookSignature($this->provider());
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            throw new InvalidWebhookPayload($this->provider(), 'not a JSON object');
        }

        /** @var array{id?: mixed, charge_id?: mixed, type?: mixed} $payload */

        return new WebhookNotificationData(
            eventId: (string) ($payload['id'] ?? ''),
            providerChargeId: (string) ($payload['charge_id'] ?? ''),
            type: (string) ($payload['type'] ?? 'unknown'),
            payload: $payload,
        );
    }

    /**
     * The customer paid: from now on the provider reports the charge paid.
     */
    public function markAsPaid(string $providerId, ?CarbonImmutable $paidAt = null): void
    {
        $charge = $this->get($providerId);
        $charge['status'] = ProviderChargeStatus::Paid->value;
        $charge['paid_at'] = ($paidAt ?? CarbonImmutable::now())->toIso8601String();
        $this->put($providerId, $charge);
    }

    public function markAsFailed(string $providerId): void
    {
        $this->setStatus($providerId, ProviderChargeStatus::Failed);
    }

    public function markAsExpired(string $providerId): void
    {
        $this->setStatus($providerId, ProviderChargeStatus::Expired);
    }

    /**
     * Refunds asked from now on stay pending until settleRefund().
     */
    public function holdRefunds(bool $hold = true): void
    {
        $this->cache->put(self::PREFIX . 'hold_refunds', $hold, self::TTL_SECONDS);
    }

    public function settleRefund(string $providerId, string $providerRefundId, PaymentRefundStatus $status): void
    {
        $charge = $this->get($providerId);

        foreach ($charge['refunds'] as $index => $refund) {
            if ($refund['id'] === $providerRefundId) {
                $charge['refunds'][$index]['status'] = $status->value;
                $charge['refunds'][$index]['refunded_at'] = $status->isSucceeded() ? CarbonImmutable::now()->toIso8601String() : null;
            }
        }

        $this->put($providerId, $charge);
    }

    /**
     * A signed webhook about the charge, as the fake provider would send it. Extra payload keys are kept but, like any
     * provider's, never decide a status.
     *
     * @param  array<string, mixed>  $extra
     * @return array{body: string, headers: array<string, list<string>>}
     */
    public function webhook(string $providerId, string $type = 'charge.updated', array $extra = []): array
    {
        $body = json_encode(['id' => 'fake_evt_' . Str::lower((string) Str::ulid()), 'charge_id' => $providerId, 'type' => $type, ...$extra], JSON_THROW_ON_ERROR);

        return ['body' => $body, 'headers' => [self::SIGNATURE_HEADER => [$this->sign($body)], 'content-type' => ['application/json']]];
    }

    public function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) config('app.key'));
    }

    private function setStatus(string $providerId, ProviderChargeStatus $status, bool $onlyIfPending = false): void
    {
        $charge = $this->get($providerId);

        if ($onlyIfPending && ! ProviderChargeStatus::from($charge['status'])->isPending()) {
            return;
        }

        $charge['status'] = $status->value;
        $this->put($providerId, $charge);
    }

    /**
     * @return FakeCharge
     */
    private function get(string $providerId): array
    {
        /** @var FakeCharge|null $charge */
        $charge = $this->cache->get(self::PREFIX . $providerId);

        return $charge ?? throw new RuntimeException("Unknown fake charge {$providerId}.");
    }

    /**
     * @param  FakeCharge  $charge
     */
    private function put(string $providerId, array $charge): void
    {
        $this->cache->put(self::PREFIX . $providerId, $charge, self::TTL_SECONDS);
    }
}
