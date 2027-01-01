<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Inventory\Models\StockLevel;

final class ListStockLevelsRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('viewAny', StockLevel::class);
    }
}
