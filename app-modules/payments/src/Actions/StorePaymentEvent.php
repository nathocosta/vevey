<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\Log;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\Exceptions\InvalidWebhookPayload;
use Vevey\Payments\Exceptions\InvalidWebhookSignature;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;

/**
 * Keeps a webhook of the bound provider after checking its signature, exactly as it arrived (body and headers, for
 * audit) next to what was read from it. The unique `(provider, event_id)` makes a repeated notice a no-op: it returns
 * null and nothing else happens. A notice without an event id is refused; one about no charge (an account or payout
 * notice) is ignored, also returning null, so the provider gets its 200 and does not send it again. Nothing here reads
 * a status from the payload.
 */
final readonly class StorePaymentEvent
{
    /**
     * Never stored: any header whose name points to a credential or a cookie, which a proxy or a misconfigured provider
     * might send along. The provider's signature is kept: it is a hash of the body, not a secret.
     */
    private const string SECRET_HEADER = '/authorization|cookie|token|secret|password|api[-_]?key/i';

    public function __construct(private PaymentGateway $gateway) {}

    /**
     * @param  array<string, list<string|null>>  $headers
     *
     * @throws InvalidWebhookSignature
     * @throws InvalidWebhookPayload
     */
    public function handle(string $body, array $headers): ?PaymentEvent
    {
        $notification = $this->gateway->parseWebhook($body, $headers);
        $provider = $this->gateway->provider();

        throw_if(trim($notification->eventId) === '', InvalidWebhookPayload::class, $provider, 'no event id');

        if (trim($notification->providerChargeId) === '') {
            Log::info('A payment notice about no charge was ignored.', ['provider' => $provider->value, 'event_id' => $notification->eventId, 'type' => $notification->type]);

            return null;
        }

        $event = PaymentEvent::query()->createOrFirst(
            ['provider' => $provider, 'event_id' => $notification->eventId],
            [
                'payment_id' => Payment::query()
                    ->where('provider', $provider)
                    ->where('provider_id', $notification->providerChargeId)
                    ->value('id'),
                'provider_charge_id' => $notification->providerChargeId,
                'type' => $notification->type,
                'payload' => $notification->payload,
                'raw_body' => $body,
                'headers' => array_filter($headers, fn (string $name): bool => preg_match(self::SECRET_HEADER, $name) !== 1, ARRAY_FILTER_USE_KEY),
            ],
        );

        return $event->wasRecentlyCreated ? $event : null;
    }
}
