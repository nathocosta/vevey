<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\Orders\DTOs\BuyerData;
use Vevey\Orders\DTOs\PlaceOrderData;
use Vevey\Orders\DTOs\PlaceOrderItemData;
use Vevey\Orders\Enums\OrderChannel;
use Vevey\Orders\Models\Order;
use Vevey\Payments\Enums\PaymentMethod;

final class CreateCounterSaleRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Order::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'uuid'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'uuid', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:' . PlaceOrder::MAX_QUANTITY],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function toDto(): PlaceOrderData
    {
        /** @var array{order_id: string, items: list<array{product_id: string, quantity: int|string}>, payment_method: string, customer_name: string, customer_phone?: string|null} $data */
        $data = $this->safe()->all();

        return new PlaceOrderData(
            orderId: $data['order_id'],
            channel: OrderChannel::Pos,
            paymentMethod: PaymentMethod::from($data['payment_method']),
            buyer: new BuyerData($data['customer_name'], phone: $data['customer_phone'] ?? null),
            items: array_map(static fn (array $item): PlaceOrderItemData => new PlaceOrderItemData($item['product_id'], (int) $item['quantity']), $data['items']),
            sellerId: $this->user()?->id,
        );
    }
}
