<?php

declare(strict_types=1);

namespace Vevey\Payments\Console\Commands;

use Illuminate\Console\Command;
use Vevey\Payments\Actions\ProcessPaymentEvent;
use Vevey\Payments\Actions\StorePaymentEvent;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;

/**
 * Plays the customer and the provider in development: changes a fake charge (paid by default) and delivers the
 * provider's webhook through the same path a real one takes, so the payment changes only after the query.
 */
final class FakePayCommand extends Command
{
    protected $signature = 'payments:fake-pay
        {payment : The payment id}
        {--status=paid : paid, failed or expired}';

    protected $description = 'Simulate the fake provider paying, declining or expiring a charge (development only)';

    public function handle(PaymentGateway $gateway, StorePaymentEvent $store, ProcessPaymentEvent $process): int
    {
        if (! $gateway instanceof FakePaymentGateway) {
            $this->error('O provedor ligado não é o simulado.');

            return self::FAILURE;
        }

        $status = (string) $this->option('status');

        if (! in_array($status, ['paid', 'failed', 'expired'], true)) {
            $this->error("Status desconhecido: {$status}. Use paid, failed ou expired.");

            return self::FAILURE;
        }

        $payment = Payment::query()->find((string) $this->argument('payment'));

        if ($payment === null || $payment->provider_id === null || ! $payment->provider->isFake()) {
            $this->error('Cobrança do provedor simulado não encontrada.');

            return self::FAILURE;
        }

        match ($status) {
            'paid' => $gateway->markAsPaid($payment->provider_id),
            'failed' => $gateway->markAsFailed($payment->provider_id),
            default => $gateway->markAsExpired($payment->provider_id),
        };

        $webhook = $gateway->webhook($payment->provider_id);
        $event = $store->handle($webhook['body'], $webhook['headers']);

        if ($event instanceof PaymentEvent) {
            $process->handle($event->id);
        }

        $this->info('Cobrança agora: ' . $payment->refresh()->status->getLabel());

        return self::SUCCESS;
    }
}
