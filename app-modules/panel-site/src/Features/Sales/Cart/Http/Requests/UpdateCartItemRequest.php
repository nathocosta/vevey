<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\PanelSite\Shared\Support\Cart;

final class UpdateCartItemRequest extends FormRequest
{
    public function authorize(Cart $cart): bool
    {
        abort_unless($cart->has((string) $this->route('productId')), 404);

        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['quantity' => ['required', 'integer', 'min:1', 'max:' . PlaceOrder::MAX_QUANTITY]];
    }

    public function quantity(): int
    {
        return $this->safe()->integer('quantity');
    }
}
