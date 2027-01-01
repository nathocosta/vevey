<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Enums\OrderPaymentStatus;
use Vevey\Orders\Models\OrderStatusHistory;

final class OrderHistoryData extends Data
{
    public function __construct(
        public string $id,
        public ?string $createdAt,
        public OptionData $kind,
        public OptionData $status,
        public string $by,
    ) {}

    public static function fromModel(OrderStatusHistory $history): self
    {
        return new self(
            id: $history->id,
            createdAt: $history->created_at?->toIso8601String(),
            kind: OptionData::fromEnum($history->kind),
            status: OptionData::fromEnum($history->kind->isPayment() ? OrderPaymentStatus::from($history->to_status) : FulfillmentStatus::from($history->to_status)),
            by: $history->getRelation('user')->name ?? __('panel-admin::orders.by_the_system'),
        );
    }
}
