<?php

declare(strict_types=1);

namespace Vevey\Customers\DTOs;

use SensitiveParameter;

final readonly class ChangePasswordData
{
    public function __construct(
        public string $customerId,
        #[SensitiveParameter]
        public string $currentPassword,
        #[SensitiveParameter]
        public string $newPassword,
    ) {}
}
