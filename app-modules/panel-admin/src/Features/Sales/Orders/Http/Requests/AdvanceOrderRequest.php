<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\Orders\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Orders\Enums\FulfillmentStatus;
use Vevey\Orders\Models\Order;

final class AdvanceOrderRequest extends FormRequest
{
    public function authorize(#[RouteParameter('order')] Order $order, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $order);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'to' => ['required', Rule::enum(FulfillmentStatus::class)],
            'tracking_code' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function to(): FulfillmentStatus
    {
        return FulfillmentStatus::from($this->safe()->string('to')->toString());
    }

    public function trackingCode(): ?string
    {
        return $this->safe()->string('tracking_code')->toString() ?: null;
    }
}
