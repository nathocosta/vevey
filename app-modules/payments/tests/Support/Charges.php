<?php

declare(strict_types=1);

namespace Vevey\Payments\Tests\Support;

use Brick\Money\Money;
use Carbon\CarbonImmutable;
use Vevey\Payments\Actions\CreateCharge;
use Vevey\Payments\Actions\RecordManualPayment;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\DTOs\CreateChargeData;
use Vevey\Payments\DTOs\RecordManualPaymentData;
use Vevey\Payments\Enums\PaymentMethod;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Models\Payment;

use function Pest\Laravel\call;

/**
 * Arranges charges through the module's own Actions and the fake provider (its state lives in the cache, so any
 * instance sees the same charges), so the table and the provider agree in the
 * setup of a test. Orders come from the caller: this module cannot import them.
 */
final class Charges
{
    public static function gateway(): FakePaymentGateway
    {
        return resolve(FakePaymentGateway::class);
    }

    public static function pix(string $orderId, Money $amount, ?CarbonImmutable $expiresAt = null): ChargeData
    {
        return resolve(CreateCharge::class)->handle(new CreateChargeData(
            orderId: $orderId,
            amount: $amount,
            method: PaymentMethod::Pix,
            expiresAt: $expiresAt ?? CarbonImmutable::now()->addMinutes(30),
        ));
    }

    /**
     * A credit card charge: no expiry, the provider answers when the bank decides.
     */
    public static function card(string $orderId, Money $amount): ChargeData
    {
        return resolve(CreateCharge::class)->handle(new CreateChargeData(
            orderId: $orderId,
            amount: $amount,
            method: PaymentMethod::CreditCard,
        ));
    }

    /**
     * A Pix the customer already paid and the system already recorded.
     */
    public static function paidPix(string $orderId, Money $amount): Payment
    {
        $charge = self::pix($orderId, $amount);
        self::gateway()->markAsPaid(self::providerId($charge));
        self::deliverWebhook($charge);

        return Payment::query()->findOrFail($charge->paymentId);
    }

    public static function atTheCounter(string $orderId, Money $amount, PaymentMethod $method = PaymentMethod::Cash): ChargeData
    {
        return resolve(RecordManualPayment::class)->handle(new RecordManualPaymentData(
            orderId: $orderId,
            amount: $amount,
            method: $method,
        ));
    }

    public static function providerId(ChargeData $charge): string
    {
        return (string) Payment::query()->whereKey($charge->paymentId)->value('provider_id');
    }

    /**
     * Posts the fake provider's signed webhook about the charge to the real route.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function deliverWebhook(ChargeData $charge, array $extra = []): void
    {
        $webhook = self::gateway()->webhook(self::providerId($charge), extra: $extra);

        call('POST', route('payments::webhooks.store', ['provider' => 'fake']), server: self::server($webhook['headers']), content: $webhook['body'])
            ->assertOk();
    }

    /**
     * @param  array<string, list<string>>  $headers
     * @return array<string, string>
     */
    public static function server(array $headers): array
    {
        $server = [];
        foreach ($headers as $name => $values) {
            $key = mb_strtoupper(str_replace('-', '_', $name));
            $server[$key === 'CONTENT_TYPE' ? $key : 'HTTP_' . $key] = $values[0];
        }

        return $server;
    }
}
