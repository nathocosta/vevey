<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Vevey\Customers\DTOs\PasswordTokenData;

/**
 * Never queued: the token would stay readable in the jobs table. What is queued is who sends it.
 * It says nothing the customer typed: anyone can register with the email of someone else, and a link in the name would reach
 * that person from the shop.
 */
final class PasswordLink extends Notification
{
    public function __construct(private readonly PasswordTokenData $data) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $texts = 'panel-site::account.password_link.' . ($this->data->hasAccount ? 'forgotten' : 'first');
        $shop = config()->string('app.name');

        return new MailMessage()
            ->subject(__("{$texts}.subject", ['shop' => $shop]))
            ->greeting(__('panel-site::account.password_link.greeting'))
            ->line(__("{$texts}.body", ['shop' => $shop]))
            ->action(__("{$texts}.action"), route('site.new-password.create', ['token' => $this->data->token, 'email' => $this->data->email]))
            ->line(__('panel-site::account.password_link.expires', ['hours' => intdiv(config()->integer('auth.passwords.customers.expire'), 60)]))
            ->line(__("{$texts}.ignore"))
            ->salutation($shop);
    }
}
