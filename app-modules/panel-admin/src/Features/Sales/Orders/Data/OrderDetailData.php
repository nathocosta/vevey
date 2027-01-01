<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;

final class OrderDetailData extends Data
{
    /**
     * @param  array<int, string>  $notices
     * @param  array<int, OrderItemData>  $items
     * @param  array<int, OrderPaymentData>  $payments
     * @param  array<int, OrderHistoryData>  $history
     */
    public function __construct(
        public string $id,
        public string $number,
        public ?string $createdAt,
        public OptionData $channel,
        public OptionData $paymentStatus,
        public OptionData $fulfillmentStatus,
        public OptionData $deliveryMethod,
        public bool $isDelivery,
        public ?string $customerId,
        public string $customerName,
        public ?string $customerPhone,
        public ?string $customerEmail,
        public ?string $sellerName,
        public ?string $address,
        public ?string $shippingMethod,
        public ?string $trackingCode,
        public int $subtotalCents,
        public int $discountCents,
        public int $shippingCents,
        public int $totalCents,
        public array $notices,
        public array $items,
        public array $payments,
        public array $history,
        public ?OptionData $nextStep,
        public bool $nextStepTakesTrackingCode,
        public bool $canTakeStock,
        public bool $canRefund,
    ) {}
}
