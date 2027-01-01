<?php

declare(strict_types=1);

namespace Vevey\Orders\DTOs;

use Vevey\Payments\DTOs\ChargeData;

/**
 * The order just placed and its charge. Online, the charge may come back pending with no Pix code, when the provider did
 * not answer: the screen shows "gerando o Pix" and asks again. At the counter it is already paid.
 */
final readonly class PlacedOrderData
{
    public function __construct(
        public OrderData $order,
        public ChargeData $charge,
    ) {}
}
