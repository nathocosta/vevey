<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Checkout\Data;

use Spatie\LaravelData\Data;
use Vevey\Customers\Models\Customer;

/**
 * What the checkout already knows about who is buying. They may change it for this order.
 */
final class BuyerFormData extends Data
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
