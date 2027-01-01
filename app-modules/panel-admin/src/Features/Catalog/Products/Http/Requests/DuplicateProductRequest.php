<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Vevey\Catalog\DTOs\DuplicateProductData;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Support\ProductRules;

final class DuplicateProductRequest extends FormRequest
{
    public function authorize(#[RouteParameter('product')] Product $product, #[CurrentUser] User $user): bool
    {
        return ! $product->trashed() && $user->can('replicate', $product);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return Arr::only(ProductRules::all(), ['name', 'slug', 'sku']);
    }

    public function toDto(): DuplicateProductData
    {
        $input = $this->safe();

        return new DuplicateProductData($input->string('name')->toString(), $input->string('slug')->toString(), $input->string('sku')->toString());
    }
}
