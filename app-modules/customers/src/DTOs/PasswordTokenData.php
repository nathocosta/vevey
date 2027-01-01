<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use SensitiveParameter;

/**
 * What the email with the link needs. `hasAccount` tells a forgotten password from a first one.
 */
final readonly class PasswordTokenData
{
    public function __construct(
        public string $email,
        public bool $hasAccount,
        #[SensitiveParameter]
        public string $token,
    ) {}
}
