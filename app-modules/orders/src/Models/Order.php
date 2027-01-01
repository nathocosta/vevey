<?php

declare(strict_types=1);

namespace Vevey\Orders\Models;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\Database\Factories\OrderFactory;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Enums\OrderStatusKind;

/**
 * An order from any channel (ADR 4 and 5), with the buyer and the shipping address as snapshots and the totals in BRL
 * Money (ADR 1). `customer_id` and `seller_id` are plain IDs: customers and users belong to other modules.
 *
 * @property string $id
 * @property string $number
 * @property OrderChannel $channel
 * @property OrderPaymentStatus $payment_status
 * @property FulfillmentStatus $fulfillment_status
 * @property DeliveryMethod $delivery_method
 * @property string|null $customer_id
 * @property string|null $seller_id
 * @property string $customer_name
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string|null $shipping_zip_code
 * @property string|null $shipping_street
 * @property string|null $shipping_number
 * @property string|null $shipping_complement
 * @property string|null $shipping_district
 * @property string|null $shipping_city
 * @property string|null $shipping_state
 * @property string|null $shipping_method
 * @property string|null $tracking_code
 * @property Money $subtotal_cents
 * @property Money $discount_cents
 * @property Money $shipping_cents
 * @property Money $total_cents
 * @property Carbon|null $paid_at
 * @property Carbon|null $stock_taken_at
 * @property Carbon|null $shipped_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, OrderItem> $items
 * @property-read Collection<int, OrderStatusHistory> $statusHistories
 */
#[UseFactory(OrderFactory::class)]
#[Fillable([
    'number', 'channel', 'payment_status', 'fulfillment_status', 'delivery_method', 'customer_id', 'seller_id',
    'customer_name', 'customer_email', 'customer_phone', 'shipping_zip_code', 'shipping_street', 'shipping_number',
    'shipping_complement', 'shipping_district', 'shipping_city', 'shipping_state', 'shipping_method', 'tracking_code',
    'subtotal_cents', 'discount_cents', 'shipping_cents', 'total_cents', 'paid_at', 'stock_taken_at', 'shipped_at',
    'delivered_at', 'cancelled_at',
])]
#[Table(name: 'orders')]
final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use HasUuids;

    private const array UNPAID = [OrderPaymentStatus::Pending, OrderPaymentStatus::Failed, OrderPaymentStatus::Expired];

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Paid, but confirmed after the reservation expired, so nothing left the stock: the owner delivers or refunds (ADR 2).
     */
    public function isWaitingForStockDecision(): bool
    {
        return $this->payment_status->holdsMoney() && $this->stock_taken_at === null && $this->cancelled_at === null;
    }

    /**
     * The payment was confirmed after the order was cancelled: the shop has money for something it will not deliver.
     */
    public function isPaidAfterCancelled(): bool
    {
        return $this->payment_status->holdsMoney() && $this->cancelled_at !== null;
    }

    /**
     * An online order never paid whose Pix expired and whose stock is no longer held: there is no way left to pay it.
     */
    public function isPastTimeToPay(): bool
    {
        return ! $this->channel->isPos()
            && $this->cancelled_at === null
            && $this->paid_at === null
            && in_array($this->payment_status, self::UNPAID, true)
            && $this->created_at?->lessThanOrEqualTo($this->lastTimeToPay()) === true;
    }

    /**
     * An online order no money came in for. Once paid, giving up means a refund, which the shop decides.
     */
    public function canBeCancelledByBuyer(): bool
    {
        return ! $this->channel->isPos()
            && $this->cancelled_at === null
            && $this->paid_at === null
            && in_array($this->payment_status, self::UNPAID, true);
    }

    /**
     * Records the cancellation, for an action that already locked the order and checked that it may be cancelled.
     */
    public function cancel(string $note): void
    {
        $from = $this->fulfillment_status;
        $this->fulfillment_status = FulfillmentStatus::Cancelled;
        $this->cancelled_at = now();
        $this->save();
        $this->recordStatus(OrderStatusKind::Fulfillment, $from->value, FulfillmentStatus::Cancelled->value, null, $note);
    }

    /**
     * The one step the order can take now in separation and delivery, or null when there is none: it is over, not paid,
     * or paid without its stock. What already left the shop can still be marked delivered, even if refunded on the way.
     */
    public function nextFulfillmentStatus(): ?FulfillmentStatus
    {
        $isOnTheWay = $this->fulfillment_status->isShipped();

        if (! $isOnTheWay && (! $this->payment_status->holdsMoney() || $this->stock_taken_at === null)) {
            return null;
        }

        return $this->fulfillment_status->next($this->delivery_method);
    }

    /**
     * Oldest first: the ids are ordered by time, finer than created_at.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /**
     * Adds a line to the history. Every change of status goes with one, in the same transaction (ADR 4).
     */
    public function recordStatus(OrderStatusKind $kind, ?string $from, string $to, ?string $userId, ?string $note = null): void
    {
        $this->statusHistories()->create([
            'kind' => $kind,
            'from_status' => $from,
            'to_status' => $to,
            'user_id' => $userId,
            'note' => $note,
        ]);
    }

    /**
     * Paid orders whose stock never left, for the owner to settle: isWaitingForStockDecision or isPaidAfterCancelled.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function waitingForStockDecision(Builder $query): void
    {
        $query->whereNull('stock_taken_at')->whereIn('payment_status', [OrderPaymentStatus::Paid, OrderPaymentStatus::PartiallyRefunded]);
    }

    /**
     * The orders isPastTimeToPay is true for.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function pastTimeToPay(Builder $query): void
    {
        $query->where('channel', '!=', OrderChannel::Pos)
            ->whereNull('cancelled_at')
            ->whereNull('paid_at')
            ->whereIn('payment_status', self::UNPAID)
            ->where('created_at', '<=', $this->lastTimeToPay());
    }

    private function lastTimeToPay(): Carbon
    {
        return Date::instance(now()->subMinutes(PlaceOrder::MINUTES_TO_PAY + PlaceOrder::RESERVATION_SLACK_MINUTES));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => OrderChannel::class,
            'payment_status' => OrderPaymentStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
            'delivery_method' => DeliveryMethod::class,
            'subtotal_cents' => MoneyCast::class,
            'discount_cents' => MoneyCast::class,
            'shipping_cents' => MoneyCast::class,
            'total_cents' => MoneyCast::class,
            'paid_at' => 'datetime',
            'stock_taken_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
