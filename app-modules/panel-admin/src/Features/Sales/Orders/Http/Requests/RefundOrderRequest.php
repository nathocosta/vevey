<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests;

use App\Casts\MoneyCast;
use App\Models\User;
use Brick\Money\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Orders\Models\Order;
use Vevey\Payments\DTOs\RefundPaymentData;
use Vevey\Payments\Models\PaymentRefund;

final class RefundOrderRequest extends FormRequest
{
    public function authorize(#[RouteParameter('order')] Order $order, #[CurrentUser] User $user): bool
    {
        return $user->can('view', $order) && $user->can('create', PaymentRefund::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(#[RouteParameter('order')] Order $order): array
    {
        return [
            'payment_id' => ['required', 'uuid', Rule::exists('payments', 'id')->where('order_id', $order->id)],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function toDto(): RefundPaymentData
    {
        return new RefundPaymentData(
            paymentId: $this->safe()->string('payment_id')->toString(),
            amount: Money::ofMinor($this->safe()->integer('amount_cents'), MoneyCast::CURRENCY),
            reason: $this->safe()->string('reason')->toString(),
            userId: $this->user()?->id,
        );
    }
}
