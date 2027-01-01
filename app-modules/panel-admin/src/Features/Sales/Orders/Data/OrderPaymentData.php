<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Data;

use App\Data\Support\OptionData;
use Spatie\LaravelData\Data;
use Vevey\Payments\Models\Payment;

final class OrderPaymentData extends Data
{
    public function __construct(
        public string $id,
        public OptionData $method,
        public OptionData $status,
        public int $amountCents,
        public int $refundableCents,
        public ?string $paidAt,
    ) {}

    public static function fromModel(Payment $payment): self
    {
        return new self(
            id: $payment->id,
            method: OptionData::fromEnum($payment->method),
            status: OptionData::fromEnum($payment->status),
            amountCents: $payment->amount_cents->getMinorAmount()->toInt(),
            refundableCents: self::isRefundable($payment) ? $payment->refundableAmount()->getMinorAmount()->toInt() : 0,
            paidAt: $payment->paid_at?->toIso8601String(),
        );
    }

    public static function isRefundable(Payment $payment): bool
    {
        return $payment->status->isRefundable() && $payment->refundableAmount()->isPositive();
    }
}
