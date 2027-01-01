<?php

declare(strict_types=1);

namespace Vevey\Orders\Listeners;

use Vevey\Orders\Actions\SyncOrderPayment;
use Vevey\Payments\Events\PaymentCancelled;
use Vevey\Payments\Events\PaymentConfirmed;
use Vevey\Payments\Events\PaymentExpired;
use Vevey\Payments\Events\PaymentFailed;
use Vevey\Payments\Events\PaymentRefunded;

/**
 * Something changed in a charge of the order. Which event it was does not matter: it may be repeated or late (ADR 10),
 * so the order is worked out again from its charges as they stand now.
 */
final readonly class UpdateOrderPayment
{
    public function __construct(private SyncOrderPayment $sync) {}

    public function handle(PaymentConfirmed|PaymentFailed|PaymentExpired|PaymentCancelled|PaymentRefunded $event): void
    {
        $this->sync->handle($event->orderId);
    }
}
