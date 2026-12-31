<?php

declare(strict_types=1);

namespace Vevey\Payments\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Log;
use Vevey\Payments\Enums\PaymentRefundStatus;
use Vevey\Payments\Enums\PaymentStatus;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Events\PaymentRefunded;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * The only place a payment changes status, each change with its domain event. Callers hold the payment's row lock
 * inside a transaction; the events are stored in the outbox with it and delivered after the commit (ADR 10). A move the status does not
 * allow is logged and ignored: webhooks arrive out of order, and an old answer must not undo a newer one.
 */
final readonly class PaymentTransitions
{
    public function __construct(private PublishToOutbox $outbox) {}

    /**
     * Moves the payment to the status the provider reported. Returns whether anything changed.
     */
    public function moveTo(Payment $payment, PaymentStatus $status, ?CarbonImmutable $paidAt = null): bool
    {
        if ($payment->status === $status || ($status->isPaid() && $payment->status->wasPaid())) {
            return false;
        }

        if (! $payment->status->canMoveTo($status)) {
            Log::warning('Payment status move ignored.', [
                'payment_id' => $payment->id,
                'from' => $payment->status->value,
                'to' => $status->value,
            ]);

            return false;
        }

        $payment->status = $status;

        if ($status->isPaid()) {
            $payment->paid_at = Date::instance($paidAt ?? CarbonImmutable::now());
        }

        $payment->save();

        match ($status) {
            PaymentStatus::Paid => $this->outbox->handle(new PaymentConfirmed($payment->id, $payment->order_id, $payment->amount_cents, $payment->method, CarbonImmutable::instance($payment->paid_at ?? CarbonImmutable::now()))),
            PaymentStatus::Failed => $this->outbox->handle(new PaymentFailed($payment->id, $payment->order_id)),
            PaymentStatus::Expired => $this->outbox->handle(new PaymentExpired($payment->id, $payment->order_id)),
            PaymentStatus::Cancelled => $this->outbox->handle(new PaymentCancelled($payment->id, $payment->order_id)),
            PaymentStatus::Pending, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded => null,
        };

        return true;
    }

    /**
     * Records that a refund concluded: the money went back. The payment becomes partially or fully refunded.
     */
    public function refundSucceeded(Payment $payment, PaymentRefund $refund, ?CarbonImmutable $refundedAt = null): void
    {
        $refund->status = PaymentRefundStatus::Succeeded;
        $refund->refunded_at = Date::instance($refundedAt ?? CarbonImmutable::now());
        $refund->save();

        $payment->unsetRelation('refunds');
        $total = $payment->refundedAmount();
        $isFullyRefunded = $total->isGreaterThanOrEqualTo($payment->amount_cents);
        $status = $isFullyRefunded ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;

        if ($payment->status !== $status) {
            $payment->status = $status;
            $payment->save();
        }

        $this->outbox->handle(new PaymentRefunded($payment->id, $payment->order_id, $refund->id, $refund->amount_cents, $total, $isFullyRefunded));
    }
}
