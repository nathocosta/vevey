<?php

declare(strict_types=1);

namespace Vevey\Payments\Actions;

use Illuminate\Support\Facades\Log;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentEvent;

/**
 * Acts on a stored webhook: finds the payment it is about and synchronises it with the provider. The notice itself
 * changes nothing. A notice can arrive before the provider's id is recorded on our row (the provider notifies while
 * its answer to the creation is still on the way, or the sweep has not resumed a charge with no answer yet), so a
 * notice about an unknown charge waits, unprocessed, and is tried again; only after an hour is it given up, marked
 * processed and logged. If the provider cannot be reached the exception propagates and the notice stays unprocessed.
 */
final readonly class ProcessPaymentEvent
{
    public const int GIVE_UP_AFTER_MINUTES = 60;

    public function __construct(private SyncPaymentWithProvider $sync) {}

    /**
     * Returns false when the notice must be tried again later because its charge is not known yet.
     */
    public function handle(string $paymentEventId): bool
    {
        $event = PaymentEvent::query()->findOrFail($paymentEventId);

        if ($event->processed_at !== null) {
            return true;
        }

        if ($event->payment_id === null) {
            $event->payment_id = Payment::query()
                ->where('provider', $event->provider)
                ->where('provider_id', $event->provider_charge_id)
                ->value('id');
            $event->save();
        }

        if ($event->payment_id === null && $event->created_at?->copy()->addMinutes(self::GIVE_UP_AFTER_MINUTES)->isFuture() === true) {
            return false;
        }

        if ($event->payment_id === null) {
            Log::error('Payment webhook about a charge that never appeared; given up.', [
                'payment_event_id' => $event->id,
                'provider' => $event->provider->value,
                'provider_charge_id' => $event->provider_charge_id,
            ]);
        } else {
            $this->sync->handle($event->payment_id);
        }

        PaymentEvent::query()->whereKey($event->id)->whereNull('processed_at')->update(['processed_at' => now()]);

        return true;
    }
}
