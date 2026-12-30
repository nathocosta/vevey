<?php

declare(strict_types=1);

namespace Vevey\Orders\Models;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Vevey\Orders\Database\Factories\OrderFactory;
use Vevey\Orders\Enums\DeliveryMethod;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Enums\OrderPaymentStatus;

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
 * @property Carbon|null $shipped_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, OrderItem> $items
 */
#[UseFactory(OrderFactory::class)]
#[Fillable([
    'number', 'channel', 'payment_status', 'fulfillment_status', 'delivery_method', 'customer_id', 'seller_id',
    'customer_name', 'customer_email', 'customer_phone', 'shipping_zip_code', 'shipping_street', 'shipping_number',
    'shipping_complement', 'shipping_district', 'shipping_city', 'shipping_state', 'shipping_method', 'tracking_code',
    'subtotal_cents', 'discount_cents', 'shipping_cents', 'total_cents', 'paid_at', 'shipped_at', 'delivered_at',
    'cancelled_at',
])]
#[Table(name: 'orders')]
final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
