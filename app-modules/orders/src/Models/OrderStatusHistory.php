<?php

declare(strict_types=1);

namespace Vevey\Orders\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Vevey\Orders\Database\Factories\OrderStatusHistoryFactory;
use Vevey\Orders\Enums\OrderStatusKind;

/**
 * One change of an order's payment or fulfillment status (ADR 4). Append only. The statuses are kept as text because
 * they come from two enums; `kind` says which.
 *
 * @property string $id
 * @property string $order_id
 * @property OrderStatusKind $kind
 * @property string|null $from_status
 * @property string $to_status
 * @property string|null $user_id
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property-read Order $order
 */
#[UseFactory(OrderStatusHistoryFactory::class)]
#[Fillable(['order_id', 'kind', 'from_status', 'to_status', 'user_id', 'note'])]
#[Table(name: 'order_status_histories')]
final class OrderStatusHistory extends Model
{
    /** @use HasFactory<OrderStatusHistoryFactory> */
    use HasFactory;

    use HasUuids;

    public const null UPDATED_AT = null;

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
            'kind' => OrderStatusKind::class,
        ];
    }
}
