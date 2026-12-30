<?php

declare(strict_types=1);

namespace Vevey\Inventory\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Vevey\Inventory\Database\Factories\StockReservationFactory;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Policies\StockReservationPolicy;

/**
 * Stock held for an order between checkout and payment (ADR 2). `order_id` and `product_id` are plain columns: the
 * inventory declares no relation to the orders and catalog models (ADR 8).
 *
 * @property string $id
 * @property string $order_id
 * @property string $product_id
 * @property int $qty
 * @property StockReservationStatus $status
 * @property Carbon $expires_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[UseFactory(StockReservationFactory::class)]
#[UsePolicy(StockReservationPolicy::class)]
#[Fillable(['order_id', 'product_id', 'qty', 'status', 'expires_at', 'resolved_at'])]
#[Table(name: 'stock_reservations')]
final class StockReservation extends Model
{
    /** @use HasFactory<StockReservationFactory> */
    use HasFactory;

    use HasUuids;

    public function isExpired(): bool
    {
        return $this->expires_at->lessThanOrEqualTo(now());
    }

    /**
     * @param  Builder<StockReservation>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', StockReservationStatus::Active);
    }

    /**
     * Still holding stock at the given moment: active and not yet expired. The one definition of a reservation that
     * counts; read it through StockAvailability, never again in a query of its own (ADR 2, decided 2026-12-20).
     *
     * @param  Builder<StockReservation>  $query
     */
    #[Scope]
    protected function holding(Builder $query, CarbonInterface $at): void
    {
        $query->where('status', StockReservationStatus::Active)->where('expires_at', '>', $at);
    }

    /**
     * Active but past its expiry: no longer holds stock, waiting to be marked released (lazy expiry, ADR 2).
     *
     * @param  Builder<StockReservation>  $query
     */
    #[Scope]
    protected function expired(Builder $query): void
    {
        $query->where('status', StockReservationStatus::Active)->where('expires_at', '<=', now());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'status' => StockReservationStatus::class,
            'expires_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
