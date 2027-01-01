<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Jobs;

use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Vevey\PanelSite\Features\Account\PasswordLink\Support\PasswordLinkSender;

/**
 * Queued for every email asked for, known or not, so the time the page takes does not tell who is a customer.
 */
final class SendPasswordLinkJob implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public readonly string $email) {}

    public function handle(PasswordLinkSender $sender): void
    {
        $sender->send($this->email);
    }
}
