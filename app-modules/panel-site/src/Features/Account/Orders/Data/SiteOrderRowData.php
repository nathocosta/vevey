<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\PanelSite\Features\Account\Orders\Enums\OrderSituation;

final class SiteOrderRowData extends Data
{
    /**
     * @param  array<int, SiteOrderItemData>  $items
     */
    public function __construct(
        public string $id,
        public string $number,
        public ?string $createdAt,
        public OptionData $situation,
        public string $note,
        public bool $canPay,
        public int $totalCents,
        public array $items,
    ) {}

    public static function fromModel(Order $order): self
    {
        $situation = OrderSituation::of($order);

        return new self(
            id: $order->id,
            number: $order->number,
            createdAt: $order->created_at?->toIso8601String(),
            situation: OptionData::fromEnum($situation),
            note: $situation->getDescription(),
            canPay: $situation->isAwaitingPayment(),
            totalCents: $order->total_cents->getMinorAmount()->toInt(),
            items: array_values($order->items->map(static fn (OrderItem $item): SiteOrderItemData => SiteOrderItemData::fromModel($item))->all()),
        );
    }
}
