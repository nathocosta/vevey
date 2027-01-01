<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Vevey\Customers\Events\CustomerRegistered;
use Vevey\Customers\Models\Customer;
use Vevey\PanelSite\Features\Account\PasswordLink\Support\PasswordLinkSender;
use Vevey\Shared\Support\CurrentOutboxMessage;

/**
 * Who the staff registered with an email gets a link to create the password, and with it buys in the store. Queued, because
 * it arrives through the outbox, and sent once per message (ADR 10).
 */
final class InviteCustomerToSetPassword implements ShouldQueue
{
    public int $tries = 5;

    /**
     * Seconds until each retry. The outbox already counts the message as delivered, so the queue has to insist.
     *
     * @var list<int>
     */
    public array $backoff = [60, 300, 900, 3600];

    public function __construct(private readonly PasswordLinkSender $sender) {}

    public function handle(CustomerRegistered $event): void
    {
        $customer = Customer::query()->find($event->customerId);
        $key = 'site.password-invitation:' . (CurrentOutboxMessage::id() ?? $event->customerId);

        if (! $customer instanceof Customer || $customer->email === null || $customer->hasAccount() || Cache::has($key)) {
            return;
        }

        $this->sender->send($customer->email);
        Cache::put($key, true, now()->addWeek());
    }
}
