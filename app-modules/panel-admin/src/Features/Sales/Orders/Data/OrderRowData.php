<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Orders\Models\Order;

final class OrderRowData extends Data
{
    public function __construct(
        public string $id,
        public string $number,
        public ?string $createdAt,
        public string $customerName,
        public int $totalCents,
        public OptionData $channel,
        public OptionData $paymentStatus,
        public OptionData $fulfillmentStatus,
        public OptionData $deliveryMethod,
    ) {}

    public static function fromModel(Order $order): self
    {
        return new self(
            id: $order->id,
            number: $order->number,
            createdAt: $order->created_at?->toIso8601String(),
            customerName: $order->customer_name,
            totalCents: $order->total_cents->getMinorAmount()->toInt(),
            channel: OptionData::fromEnum($order->channel),
            paymentStatus: OptionData::fromEnum($order->payment_status),
            fulfillmentStatus: OptionData::fromEnum($order->fulfillment_status),
            deliveryMethod: OptionData::fromEnum($order->delivery_method),
        );
    }
}
