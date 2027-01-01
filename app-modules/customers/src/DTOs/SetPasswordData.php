<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use SensitiveParameter;

final readonly class SetPasswordData
{
    public function __construct(
        public string $email,
        #[SensitiveParameter]
        public string $token,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
