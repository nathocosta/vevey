<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockMovements\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;
use Vevey\Orders\Models\Order;

final class StockMovementRowData extends Data
{
    public function __construct(
        public string $id,
        public ?string $createdAt,
        public string $sku,
        public string $name,
        public OptionData $reason,
        public int $quantity,
        public int $balanceAfter,
        public string $origin,
        public ?string $orderId,
        public ?string $userName,
        public ?string $note,
    ) {}

    /**
     * The origin names the invoice of a receipt, the count, or the order of a sale.
     */
    public static function fromModel(StockMovement $movement, bool $canSeeOrders): self
    {
        $product = $movement->getRelation('product');
        $reference = $movement->getRelation('reference');

        return new self(
            id: $movement->id,
            createdAt: $movement->created_at?->toIso8601String(),
            sku: $product instanceof Product ? $product->sku : '—',
            name: $product instanceof Product ? $product->name : $movement->product_id,
            reason: OptionData::fromEnum($movement->reason),
            quantity: $movement->qty,
            balanceAfter: $movement->balance_after,
            origin: match (true) {
                $reference instanceof Order => __('panel-admin::inventory.origin.order', ['number' => $reference->number]),
                $reference instanceof StockOperation && $reference->type->isCount() => __('panel-admin::inventory.origin.count'),
                $reference instanceof StockOperation => $reference->document ?? __('panel-admin::inventory.origin.receipt'),
                default => $movement->reference_type,
            },
            orderId: $canSeeOrders && $reference instanceof Order ? $reference->id : null,
            userName: $movement->user?->name,
            note: $movement->note,
        );
    }
}
