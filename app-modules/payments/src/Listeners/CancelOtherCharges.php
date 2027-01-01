<?php

declare(strict_types=1);

namespace Vevey\Payments\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Vevey\Payments\Actions\CancelCharge;
use Vevey\Payments\DTOs\ChargeData;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Models\Payment;

/**
 * A charge of the order was paid: its other open charges are cancelled, so a Pix left open on the customer's phone is not
 * paid too (ADR 1, decided 2027-01-01). Only charges of the same order. Queued, because it talks to the provider; running
 * twice changes nothing. A cancellation the provider does not take is asked again by the sweep.
 */
final class CancelOtherCharges implements ShouldQueue
{
    public int $tries = 5;

    /**
     * Seconds until each retry. The outbox already counts the message as delivered, so the queue has to insist.
     *
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(private readonly CancelCharge $cancel) {}

    public function handle(PaymentConfirmed $event): void
    {
        Payment::query()
            ->where('order_id', $event->orderId)
            ->whereKeyNot($event->paymentId)
            ->where('status', PaymentStatus::Pending)
            ->pluck('id')
            ->each(fn (string $paymentId): ChargeData => $this->cancel->handle($paymentId));
    }
}
