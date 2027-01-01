<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Account\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Vevey\Orders\Models\Order;
use Vevey\PanelSite\Shared\Support\CustomerOrders;

final class CancelOwnOrderRequest extends FormRequest
{
    /**
     * The order of someone else answers the same as one that does not exist.
     */
    public function authorize(CustomerOrders $orders): bool
    {
        $order = $this->route('order');
        abort_unless($order instanceof Order && $orders->has($order->id), 404);

        return true;
    }
}
