<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Queries;

use App\Data\Support\OptionData;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Vevey\Catalog\Models\Product;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;
use Vevey\Orders\Models\OrderItem;
use Vevey\Orders\Models\OrderStatusHistory;
use Vevey\PanelSite\Features\Account\Orders\Data\OrderStepData;
use Vevey\PanelSite\Features\Account\Orders\Data\PixData;
use Vevey\PanelSite\Features\Account\Orders\Data\SiteOrderDetailData;
use Vevey\PanelSite\Features\Account\Orders\Data\SiteOrderItemData;
use Vevey\PanelSite\Features\Account\Orders\Enums\OrderSituation;
use Vevey\Payments\Actions\FindOrderCharges;
use Vevey\Payments\DTOs\ChargeData;

final readonly class SiteOrderDetailQuery
{
    public function __construct(private FindOrderCharges $charges) {}

    public function for(Order $order): SiteOrderDetailData
    {
        $order->load(['items', 'statusHistories']);
        $situation = OrderSituation::of($order);
        $charges = $this->charges->handle($order->id);
        $slugs = Product::query()->where('is_active', true)->whereKey($order->items->pluck('product_id'))->pluck('slug', 'id')->all();
        $paid = array_find($charges, static fn (ChargeData $charge): bool => $charge->paidAt instanceof CarbonImmutable);

        return new SiteOrderDetailData(
            id: $order->id,
            number: $order->number,
            createdAt: $order->created_at?->toIso8601String(),
            situation: OptionData::fromEnum($situation),
            note: $situation->getDescription(),
            steps: $situation->isUnderWay() ? $this->steps($order) : [],
            items: array_values($order->items->map(static fn (OrderItem $item): SiteOrderItemData => SiteOrderItemData::fromModel($item, $slugs[$item->product_id] ?? null))->all()),
            shippingCents: $order->shipping_cents->getMinorAmount()->toInt(),
            discountCents: $order->discount_cents->getMinorAmount()->toInt(),
            totalCents: $order->total_cents->getMinorAmount()->toInt(),
            pix: $situation->isAwaitingPayment() ? $this->pix($charges) : null,
            paymentMethod: $paid?->method->getLabel(),
            paidAt: $paid?->paidAt?->toIso8601String(),
            isPickup: $order->delivery_method->isPickup(),
            address: $this->address($order),
            trackingCode: $order->tracking_code,
            mayStillBePaid: $situation->isAwaitingPayment() || $situation->isPaymentLate(),
            canCancel: $order->canBeCancelledByBuyer(),
            onlyShopCancels: $situation->isPaidAndAtTheShop(),
        );
    }

    /**
     * @param  list<ChargeData>  $charges
     */
    private function pix(array $charges): ?PixData
    {
        $last = Arr::last($charges);

        if ($last instanceof ChargeData && ! $last->method->isPix()) {
            return null;
        }

        return new PixData($last?->pixCode, $last?->expiresAt?->toIso8601String());
    }

    /**
     * From paid to the customer's hands, with the time each step was reached.
     *
     * @return list<OrderStepData>
     */
    private function steps(Order $order): array
    {
        $isPickup = $order->delivery_method->isPickup();
        $steps = [[OrderSituation::Received->getLabel(), $order->paid_at?->toIso8601String(), FulfillmentStatus::Pending]];

        for ($status = FulfillmentStatus::Preparing; $status instanceof FulfillmentStatus; $status = $status->next($order->delivery_method)) {
            $label = match (true) {
                $status->isReady() && $isPickup => OrderSituation::ReadyForPickup->getLabel(),
                $status->isDelivered() && $isPickup => OrderSituation::PickedUp->getLabel(),
                default => $status->getLabel(),
            };
            $steps[] = [$label, $this->reachedAt($order, $status), $status];
        }

        $current = array_find_key($steps, static fn (array $step): bool => $step[2] === $order->fulfillment_status) ?? 0;
        $data = [];

        foreach ($steps as $index => [$label, $at]) {
            $data[] = new OrderStepData($label, $at, $index < $current, $index === $current);
        }

        return $data;
    }

    private function reachedAt(Order $order, FulfillmentStatus $status): ?string
    {
        return $order->statusHistories
            ->last(static fn (OrderStatusHistory $line): bool => $line->kind->isFulfillment() && $line->to_status === $status->value)
            ?->created_at
            ?->toIso8601String();
    }

    private function address(Order $order): ?string
    {
        if ($order->shipping_street === null) {
            return null;
        }

        return implode(', ', array_filter([
            $order->shipping_street, $order->shipping_number, $order->shipping_complement, $order->shipping_district,
            implode('/', array_filter([$order->shipping_city, $order->shipping_state])),
        ]));
    }
}
