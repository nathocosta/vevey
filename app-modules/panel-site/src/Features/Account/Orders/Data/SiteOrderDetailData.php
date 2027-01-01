<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;

final class SiteOrderDetailData extends Data
{
    /**
     * @param  array<int, OrderStepData>  $steps  empty while the order is not under way
     * @param  array<int, SiteOrderItemData>  $items
     */
    public function __construct(
        public string $id,
        public string $number,
        public ?string $createdAt,
        public OptionData $situation,
        public string $note,
        public array $steps,
        public array $items,
        public int $shippingCents,
        public int $discountCents,
        public int $totalCents,
        public ?PixData $pix,
        public ?string $paymentMethod,
        public ?string $paidAt,
        public bool $isPickup,
        public ?string $address,
        public ?string $trackingCode,
        public bool $mayStillBePaid,
        public bool $canCancel,
        public bool $onlyShopCancels,
    ) {}
}
