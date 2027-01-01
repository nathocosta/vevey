<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Orders\Models\Order;

final class SearchProductsForSaleRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', Order::class);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }

    public function search(): string
    {
        return $this->safe()->string('search')->toString();
    }
}
