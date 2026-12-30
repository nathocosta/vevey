<?php

declare(strict_types=1);

namespace Vevey\Inventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use LogicException;
use Vevey\Inventory\Database\Factories\StockOperationFactory;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Policies\StockOperationPolicy;

/**
 * A receipt or a count posted from the panel; its ledger lines reference it. Append-only, like the ledger.
 *
 * @property string $id
 * @property StockOperationType $type
 * @property string|null $document
 * @property string|null $user_id
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read Collection<int, StockMovement> $movements
 */
#[UseFactory(StockOperationFactory::class)]
#[UsePolicy(StockOperationPolicy::class)]
#[Fillable(['id', 'type', 'document', 'user_id', 'note'])]
#[Table(name: 'stock_operations')]
final class StockOperation extends Model
{
    /** @use HasFactory<StockOperationFactory> */
    use HasFactory;

    use HasUuids;

    public const null UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphMany<StockMovement, $this>
     */
    public function movements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }

    protected static function booted(): void
    {
        self::updating(static fn (): never => throw new LogicException('Stock operations are append-only.'));
        self::deleting(static fn (): never => throw new LogicException('Stock operations are append-only.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockOperationType::class,
        ];
    }
}
