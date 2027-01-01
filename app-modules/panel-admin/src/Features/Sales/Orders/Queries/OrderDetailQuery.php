<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Queries;

use App\Data\Support\OptionData;
use App\Models\User;
use Brick\Money\Money;
use Vevey\Customers\Models\Customer;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Data\OrderDetailData;
use Vevey\PanelAdmin\Features\Sales\Orders\Data\OrderHistoryData;
use Vevey\PanelAdmin\Features\Sales\Orders\Data\OrderItemData;
use Vevey\PanelAdmin\Features\Sales\Orders\Data\OrderPaymentData;
use Vevey\PanelAdmin\Features\Sales\Orders\Support\PaidTwice;
use Vevey\Payments\Models\Payment;
use Vevey\Payments\Models\PaymentRefund;

/**
 * Everything about one order: where it stands, what was bought, where it goes, how it was paid and who did what, with what
 * this person may do to it now.
 */
final readonly class OrderDetailQuery
{
    public function for(Order $order, User $user): OrderDetailData
    {
        $order->load(['items', 'seller', 'statusHistories.user']);
        $payments = Payment::query()->with('refunds')->where('order_id', $order->id)->oldest()->get();
        $next = $order->nextFulfillmentStatus();
        $maySettle = $user->can('create', PaymentRefund::class);

        return new OrderDetailData(
            id: $order->id,
            number: $order->number,
            createdAt: $order->created_at?->toIso8601String(),
            channel: OptionData::fromEnum($order->channel),
            paymentStatus: OptionData::fromEnum($order->payment_status),
            fulfillmentStatus: OptionData::fromEnum($order->fulfillment_status),
            deliveryMethod: OptionData::fromEnum($order->delivery_method),
            isDelivery: $order->delivery_method->isDelivery(),
            customerId: $order->customer_id !== null && $user->can('viewAny', Customer::class) ? $order->customer_id : null,
            customerName: $order->customer_name,
            customerPhone: $order->customer_phone,
            customerEmail: $order->customer_email,
            sellerName: $order->getRelation('seller')?->name,
            address: $this->address($order),
            shippingMethod: $order->shipping_method,
            trackingCode: $order->tracking_code,
            subtotalCents: $this->cents($order->subtotal_cents),
            discountCents: $this->cents($order->discount_cents),
            shippingCents: $this->cents($order->shipping_cents),
            totalCents: $this->cents($order->total_cents),
            notices: $this->notices($order),
            items: array_values($order->items->map(OrderItemData::fromModel(...))->all()),
            payments: array_values($payments->map(OrderPaymentData::fromModel(...))->all()),
            history: array_values($order->statusHistories->map(OrderHistoryData::fromModel(...))->all()),
            nextStep: $next instanceof FulfillmentStatus && $user->can('update', $order)
                ? new OptionData($next->value, __("panel-admin::orders.advance.{$next->value}"), $next->getTone())
                : null,
            nextStepTakesTrackingCode: $next?->isShipped() === true,
            canTakeStock: $maySettle && $order->isWaitingForStockDecision(),
            canRefund: $maySettle && $payments->contains(OrderPaymentData::isRefundable(...)),
        );
    }

    /**
     * @return list<string>
     */
    private function notices(Order $order): array
    {
        return array_keys(array_filter([
            __('panel-admin::orders.take_stock.paid_after_cancelled') => $order->isPaidAfterCancelled(),
            __('panel-admin::orders.take_stock.waiting') => $order->isWaitingForStockDecision(),
            __('panel-admin::orders.paid_twice') => PaidTwice::isTrueFor($order),
        ]));
    }

    private function address(Order $order): ?string
    {
        $street = implode(', ', array_filter([$order->shipping_street, $order->shipping_number, $order->shipping_complement]));
        $city = implode('/', array_filter([$order->shipping_city, $order->shipping_state]));

        return implode(' — ', array_filter([$street, $order->shipping_district, $city, $order->shipping_zip_code])) ?: null;
    }

    private function cents(Money $money): int
    {
        return $money->getMinorAmount()->toInt();
    }
}
