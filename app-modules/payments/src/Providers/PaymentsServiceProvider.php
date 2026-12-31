<?php

declare(strict_types=1);

namespace Vevey\Payments\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Vevey\Payments\Console\Commands\ReconcilePaymentsCommand;
use Vevey\Payments\Console\Commands\RetryStuckPaymentEventsCommand;
use Vevey\Payments\Contracts\PaymentGateway;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Events\PaymentRefunded;
use Vevey\Payments\Gateways\FakePaymentGateway;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Shared\Support\OutboxEventRegistry;

final class PaymentsServiceProvider extends ServiceProvider
{
    /**
     * The fake gateway stands in for a provider outside production only (decided 2026-12-20). An `integration-*`
     * module binds the real one; in production without it, resolving the contract fails loudly.
     */
    public function register(): void
    {
        Relation::morphMap([
            'payments' => Payment::class,
            'payment_events' => PaymentEvent::class,
            'payment_refunds' => PaymentRefund::class,
        ]);

        if (! $this->app->environment('production')) {
            $this->app->singletonIf(PaymentGateway::class, FakePaymentGateway::class);
        }
    }

    public function boot(): void
    {
        $this->callAfterResolving(OutboxEventRegistry::class, static function (OutboxEventRegistry $registry): void {
            $registry->register(PaymentCancelled::class, PaymentConfirmed::class, PaymentExpired::class, PaymentFailed::class, PaymentRefunded::class);
        });

        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command(ReconcilePaymentsCommand::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
            $schedule->command(RetryStuckPaymentEventsCommand::class)->everyFiveMinutes()->withoutOverlapping()->onOneServer();
        });
    }
}
