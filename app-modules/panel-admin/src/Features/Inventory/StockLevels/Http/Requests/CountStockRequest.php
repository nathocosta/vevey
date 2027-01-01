<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Inventory\DTOs\CountedStockItemData;
use Vevey\Inventory\DTOs\CountStockData;
use Vevey\Inventory\Models\StockOperation;

final class CountStockRequest extends FormRequest
{
    public function authorize(#[CurrentUser] User $user): bool
    {
        return $user->can('create', StockOperation::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'operation_id' => ['required', 'uuid'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'list', 'max:200'],
            'items.*.product_id' => ['required', 'uuid', 'distinct', Rule::exists('products', 'id')->withoutTrashed()],
            'items.*.counted_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function toDto(): CountStockData
    {
        /** @var array{operation_id: string, note?: string|null, items: list<array{product_id: string, counted_quantity: int|string, note?: string|null}>} $data */
        $data = $this->safe()->all();

        return new CountStockData(
            operationId: $data['operation_id'],
            userId: $this->user()?->id,
            items: array_map(static fn (array $item): CountedStockItemData => new CountedStockItemData($item['product_id'], (int) $item['counted_quantity'], $item['note'] ?? null), $data['items']),
            note: $data['note'] ?? null,
        );
    }
}
