<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Profile\Data;

use Spatie\LaravelData\Data;
use Vevey\Customers\Models\Customer;

final class ProfileData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
    ) {}

    public static function fromModel(Customer $customer): self
    {
        return new self($customer->name, $customer->email ?? '', $customer->mainPhone()->value ?? '');
    }
}
