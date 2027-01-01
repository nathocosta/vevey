<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Controllers;

use App\Enums\Tone;
use App\Http\Controllers\Concerns\FlashesToast;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Vevey\Orders\Models\Order;
use Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests\RefundOrderRequest;
use Vevey\Payments\Actions\RefundPayment;
use Vevey\Payments\Enums\PaymentRefundStatus;

/**
 * Gives back all or part of a payment of the order. The provider may take a while or refuse, and neither is an error, so
 * the message says how the refund stands. The stock does not come back by itself.
 */
final readonly class OrderRefundController
{
    use FlashesToast;

    public function store(RefundOrderRequest $request, Order $order, RefundPayment $refundPayment): RedirectResponse
    {
        try {
            $status = $refundPayment->handle($request->toDto())->status;
        } catch (DomainException) {
            return back()->withErrors(['amount_cents' => __('panel-admin::orders.refund.not_refundable')]);
        }

        return $this->back(__("panel-admin::orders.refund.{$status->value}"), match ($status) {
            PaymentRefundStatus::Succeeded => Tone::Success,
            PaymentRefundStatus::Pending => Tone::Warning,
            PaymentRefundStatus::Failed => Tone::Danger,
        });
    }
}
