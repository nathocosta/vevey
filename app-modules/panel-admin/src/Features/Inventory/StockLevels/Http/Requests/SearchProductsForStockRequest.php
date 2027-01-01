<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Inventory\Models\StockMovement;
use Vevey\Inventory\Models\StockOperation;

/**
 * To post a receipt or a count, and to filter the movements.
 */
final class SearchProductsForStockRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', StockOperation::class) || $user->can('viewAny', StockMovement::class);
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
