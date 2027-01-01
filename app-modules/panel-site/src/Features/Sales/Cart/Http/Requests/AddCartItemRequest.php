<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Vevey\Orders\Actions\PlaceOrder;

final class AddCartItemRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1', 'max:' . PlaceOrder::MAX_QUANTITY],
        ];
    }

    public function productId(): string
    {
        return Str::lower($this->safe()->string('product_id')->toString());
    }

    public function quantity(): int
    {
        return $this->safe()->integer('quantity');
    }
}
