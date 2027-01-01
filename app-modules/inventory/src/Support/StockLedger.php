<?php

declare(strict_types=1);

namespace Vevey\Inventory\Support;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Enums\StockMovementReason;
use Vevey\Inventory\Enums\StockOperationType;
use Vevey\Inventory\Enums\StockReservationStatus;
use Vevey\Inventory\Events\StockBelowReorderPoint;
use Vevey\Inventory\Events\StockWentNegative;
use Vevey\Inventory\Exceptions\StockOperationIdTaken;
use Vevey\Inventory\Exceptions\StockOperationIsEmpty;
use Vevey\Inventory\Exceptions\StockQuantityIsNotPositive;
use Vevey\Inventory\Models\StockLevel;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Inventory\Models\StockReservation;
use Vevey\Shared\Actions\PublishToOutbox;

/**
 * The single path that changes stock (ADR 2): locks the balances, writes the ledger line with its balance after and
 * moves the cache in the same step. Every inventory Action goes through it, always inside a database transaction.
 * Internal to the module: other modules call the Actions.
 */
final class StockLedger
{
    /**
     * Morph alias of `orders` (see the orders module), written as a string because the inventory does not import it.
     */
    public const string ORDER_REFERENCE = 'orders';

    public function __construct(private readonly PublishToOutbox $outbox) {}

    /**
     * Quantities per product, sorted by product id. Two lines of the same product become one, because the ledger keeps
     * one line per product and reference.
     *
     * @param  list<StockItemData>  $items
     * @return array<string, int>
     *
     * @throws StockOperationIsEmpty|StockQuantityIsNotPositive
     */
    public function quantitiesByProduct(array $items): array
    {
        throw_if($items === [], StockOperationIsEmpty::class);

        $quantities = [];
        foreach ($items as $item) {
            throw_if($item->quantity <= 0, StockQuantityIsNotPositive::class, $item->productId);
            $productId = self::normalizeId($item->productId);
            $quantities[$productId] = ($quantities[$productId] ?? 0) + $item->quantity;
        }

        ksort($quantities, SORT_STRING);

        return $quantities;
    }

    /**
     * Checks a reference given by another module before it reaches the append-only ledger: its type must be in the
     * morph map and the record must exist. A wrong one could not be fixed afterwards and would break every screen that
     * loads the origin of the movements (review bug 8, decided 2026-12-20). Resolved through the morph map, so the
     * inventory still imports no other module.
     *
     * @throws InvalidArgumentException when the type is unknown or the record does not exist
     */
    public function assertReferenceExists(string $referenceType, string $referenceId): void
    {
        throw_unless(Str::isUuid($referenceId), InvalidArgumentException::class, "[{$referenceId}] is not a valid id for a stock reference.");
        $model = Relation::getMorphedModel($referenceType);
        throw_if($model === null, InvalidArgumentException::class, "Unknown stock reference type [{$referenceType}].");

        throw_unless(
            $model::query()->whereKey($referenceId)->exists(),
            InvalidArgumentException::class,
            "The stock reference [{$referenceType}] {$referenceId} does not exist.",
        );
    }

    /**
     * Uuids come from other modules as strings; Postgres prints them in lower case, which is the form used as array keys
     * here, so an id in upper case names the same product.
     */
    public static function normalizeId(string $id): string
    {
        return strtolower($id);
    }

    /**
     * Serializes the Actions about one order (reserve, fulfill, release, counter sale) until the transaction ends. The
     * balances are locked per product, which alone would let two calls for the same order with different products
     * both pass the "already reserved" check. Always taken before the balances, so the order of locks is the same
     * everywhere. Call it inside a transaction.
     */
    public function lockOrder(string $orderId): void
    {
        $this->lockKey(self::ORDER_REFERENCE, $orderId);
    }

    /**
     * Serializes two submits of the same receipt or count, which may carry different products and so would not wait
     * for each other on the balances. Taken before the balances. Call it inside a transaction.
     */
    public function lockOperation(string $operationId): void
    {
        $this->lockKey('stock_operations', $operationId);
    }

    /**
     * Locks the balances of the products in product id order, so two orders with the same products never deadlock,
     * creating the balance of a product that never had one. Call it inside a transaction.
     *
     * @param  array<array-key, string>  $productIds
     * @return array<string, StockLevel> keyed by product id
     */
    public function lock(array $productIds): array
    {
        $productIds = array_values(array_unique($productIds));
        sort($productIds, SORT_STRING);

        if ($productIds === []) {
            return [];
        }

        $now = now();
        StockLevel::query()->insertOrIgnore(array_map(
            static fn (string $productId): array => ['product_id' => $productId, 'on_hand' => 0, 'created_at' => $now, 'updated_at' => $now],
            $productIds,
        ));

        return StockLevel::query()
            ->whereKey($productIds)
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('product_id')
            ->all();
    }

    /**
     * Writes one ledger line and moves the balance. A line with the same reference, reason and product is a repeat
     * (webhook or double submit) and changes nothing.
     *
     * @return bool whether a line was written
     *
     * @throws InvalidArgumentException when the sign of the quantity contradicts the reason
     */
    public function record(
        StockLevel $level,
        int $quantity,
        StockMovementReason $reason,
        string $referenceType,
        string $referenceId,
        ?string $userId,
        ?string $note = null,
    ): bool {
        $alreadyRecorded = StockMovement::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->where('reason', $reason)
            ->where('product_id', $level->product_id)
            ->exists();

        if ($alreadyRecorded) {
            return false;
        }

        throw_unless($reason->acceptsQuantity($quantity), InvalidArgumentException::class, "A {$reason->value} cannot move {$quantity} unit(s).");

        $before = $level->on_hand;
        $level->on_hand = $before + $quantity;

        StockMovement::query()->create([
            'product_id' => $level->product_id,
            'qty' => $quantity,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'balance_after' => $level->on_hand,
            'user_id' => $userId,
            'note' => $note,
        ]);
        $level->save();

        $this->announceCrossings($level, $before);

        return true;
    }

    /**
     * Marks a reservation fulfilled or released. Nothing else moves: what is reserved is read from the reservations
     * (StockAvailability), not kept in a counter.
     */
    public function resolve(StockReservation $reservation, StockReservationStatus $status): void
    {
        $reservation->update(['status' => $status, 'resolved_at' => now()]);
    }

    /**
     * Opens the receipt or count with the id the panel generated when the form opened. The same id again is a double
     * submit: returns null and the caller records nothing. The id of an operation of the other type is refused, so a
     * reused id never passes as a repeat. Call it under the products' lock.
     *
     * @param  array{document?: string|null, user_id: string|null, note: string|null}  $attributes
     *
     * @throws StockOperationIdTaken when the id belongs to an operation of another type
     * @throws InvalidArgumentException when the id is not a uuid
     */
    public function openOperation(string $operationId, StockOperationType $type, array $attributes): ?StockOperation
    {
        throw_unless(Str::isUuid($operationId), InvalidArgumentException::class, "[{$operationId}] is not a valid id for a stock operation.");

        $existing = StockOperation::query()->find($operationId);
        if ($existing !== null) {
            throw_if($existing->type !== $type, StockOperationIdTaken::class, $operationId);

            return null;
        }

        return StockOperation::query()->create(['id' => $operationId, 'type' => $type, ...$attributes]);
    }

    /**
     * Marks released the reservations past their expiry, filtered by products and by order when given, or all of them.
     * Housekeeping: an expired reservation already stopped counting when it expired. Still needed before reserving
     * again, because the unique index allows one active reservation per order and product, and because an expired line
     * must not make a new cart look different from what the order holds.
     *
     * @param  list<string>|null  $productIds
     */
    public function releaseExpired(?array $productIds = null, ?string $orderId = null): void
    {
        StockReservation::query()
            ->expired()
            ->when($productIds !== null, fn ($query) => $query->whereIn('product_id', $productIds))
            ->when($orderId !== null, fn ($query) => $query->where('order_id', $orderId))
            ->update(['status' => StockReservationStatus::Released, 'resolved_at' => now(), 'updated_at' => now()]);
    }

    /**
     * A Postgres advisory lock released at the end of the transaction. No row is needed, so the inventory does not
     * touch the orders table. Other drivers have no such lock and run unserialized (tests and production use Postgres).
     */
    private function lockKey(string $scope, string $id): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::select('select pg_advisory_xact_lock(hashtext(?), hashtext(?))', [$scope, self::normalizeId($id)]);
        }
    }

    /**
     * Announces a balance that crossed the reorder point or zero with this movement, once, not on every later sale.
     */
    private function announceCrossings(StockLevel $level, int $before): void
    {
        if ($level->reorder_point !== null && $before >= $level->reorder_point && $level->on_hand < $level->reorder_point) {
            $this->outbox->handle(new StockBelowReorderPoint($level->product_id, $level->on_hand, $level->reorder_point));
        }

        if ($before >= 0 && $level->on_hand < 0) {
            $this->outbox->handle(new StockWentNegative($level->product_id, $level->on_hand));
        }
    }
}
