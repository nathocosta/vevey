<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockMovements\Http\Requests;

use App\Models\User;
use App\Support\TableQuery;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Inventory\Models\StockMovement;

final class ListStockMovementsRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('viewAny', StockMovement::class);
    }

    public function productId(): string
    {
        return TableQuery::text($this->query('filter')['product'] ?? null);
    }
}
