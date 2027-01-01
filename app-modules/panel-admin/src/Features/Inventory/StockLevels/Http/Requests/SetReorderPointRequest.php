<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Inventory\Models\StockLevel;

final class SetReorderPointRequest extends FormRequest
{
    public function authorize(#[RouteParameter('level')] StockLevel $level, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $level);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['reorder_point' => ['present', 'nullable', 'integer', 'min:0', 'max:1000000']];
    }

    public function reorderPoint(): ?int
    {
        return $this->safe()->filled('reorder_point') ? $this->safe()->integer('reorder_point') : null;
    }
}
