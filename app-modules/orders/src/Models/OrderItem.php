<?php

declare(strict_types=1);

namespace Vevey\Orders\Models;

use App\Casts\MoneyCast;
use Brick\Money\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Orders\Database\Factories\OrderItemFactory;

/**
 * An order line with a snapshot of what was sold (ADR 3). `product_id` only links back to the catalog: the sale is
 * told by the snapshot columns, never by the current product.
 *
 * @property string $id
 * @property string $order_id
 * @property string $product_id
 * @property string $sku
 * @property string $name
 * @property int $quantity
 * @property Money $unit_price_cents
 * @property Money $discount_cents
 * @property Money $total_cents
 * @property array<string, mixed>|null $product_snapshot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Order $order
 */
#[UseFactory(OrderItemFactory::class)]
#[Fillable(['order_id', 'product_id', 'sku', 'name', 'quantity', 'unit_price_cents', 'discount_cents', 'total_cents', 'product_snapshot'])]
#[Table(name: 'order_items')]
final class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => MoneyCast::class,
            'discount_cents' => MoneyCast::class,
            'total_cents' => MoneyCast::class,
            'product_snapshot' => 'array',
        ];
    }
}
