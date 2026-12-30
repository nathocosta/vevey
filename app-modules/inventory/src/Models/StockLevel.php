<?php

declare(strict_types=1);

namespace Vevey\Inventory\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Vevey\Inventory\Database\Factories\StockLevelFactory;
use Vevey\Inventory\Policies\StockLevelPolicy;

/**
 * Cached balance of one product (ADR 2), keyed by `product_id`. `on_hand` is written only by the inventory Actions,
 * under `lockForUpdate`, in the same transaction as the ledger; it may be negative after a counter sale (ADR 5). Only
 * `reorder_point` is set by people. Reserved and available are not columns: ask StockAvailability.
 *
 * @property string $product_id
 * @property int $on_hand
 * @property int|null $reorder_point
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[UseFactory(StockLevelFactory::class)]
#[UsePolicy(StockLevelPolicy::class)]
#[Fillable(['reorder_point'])]
#[Table(name: 'stock_levels', key: 'product_id', keyType: 'string', incrementing: false)]
final class StockLevel extends Model
{
    /** @use HasFactory<StockLevelFactory> */
    use HasFactory;

    public function isBelowReorderPoint(): bool
    {
        return $this->reorder_point !== null && $this->on_hand < $this->reorder_point;
    }

    public function isNegative(): bool
    {
        return $this->on_hand < 0;
    }

    /**
     * @param  Builder<StockLevel>  $query
     */
    #[Scope]
    protected function belowReorderPoint(Builder $query): void
    {
        $query->whereNotNull('reorder_point')->whereColumn('on_hand', '<', 'reorder_point');
    }

    /**
     * @param  Builder<StockLevel>  $query
     */
    #[Scope]
    protected function negative(Builder $query): void
    {
        $query->where('on_hand', '<', 0);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'on_hand' => 'integer',
            'reorder_point' => 'integer',
        ];
    }
}
