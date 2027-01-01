<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\PasswordLink\Support;

use Illuminate\Support\Facades\Notification;
use Vevey\Customers\Actions\CreatePasswordToken;
use Vevey\Customers\DTOs\PasswordTokenData;
use Vevey\PanelSite\Features\Account\PasswordLink\Notifications\PasswordLink;

final readonly class PasswordLinkSender
{
    public function __construct(private CreatePasswordToken $createToken) {}

    public function send(string $email): void
    {
        $token = $this->createToken->handle($email);

        if ($token instanceof PasswordTokenData) {
            Notification::route('mail', $token->email)->notifyNow(new PasswordLink($token));
        }
    }
}
