<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Inventory\StockLevels\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Vevey\Inventory\DTOs\ReceiveStockData;
use Vevey\Inventory\DTOs\StockItemData;
use Vevey\Inventory\Models\StockOperation;

final class ReceiveStockRequest extends FormRequest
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
            'document' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'list', 'max:200'],
            'items.*.product_id' => ['required', 'uuid', 'distinct', Rule::exists('products', 'id')->withoutTrashed()],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function toDto(): ReceiveStockData
    {
        /** @var array{operation_id: string, document?: string|null, note?: string|null, items: list<array{product_id: string, quantity: int|string}>} $data */
        $data = $this->safe()->all();

        return new ReceiveStockData(
            operationId: $data['operation_id'],
            userId: $this->user()?->id,
            items: array_map(static fn (array $item): StockItemData => new StockItemData($item['product_id'], (int) $item['quantity']), $data['items']),
            document: $data['document'] ?? null,
            note: $data['note'] ?? null,
        );
    }
}
