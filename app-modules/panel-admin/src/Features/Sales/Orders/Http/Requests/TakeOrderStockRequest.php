<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Models\PaymentRefund;

/**
 * The alternative to delivering is refunding, so whoever may refund decides.
 */
final class TakeOrderStockRequest extends FormRequest
{
    public function authorize(#[RouteParameter('order')] Order $order, #[CurrentUser] User $user): bool
    {
        return $user->can('view', $order) && $user->can('create', PaymentRefund::class);
    }
}
