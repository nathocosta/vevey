<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\DTOs\SaveProductData;
use Vevey\Catalog\Models\Product;
use Vevey\PanelAdmin\Features\Catalog\Products\Support\ProductRules;

final class UpdateProductRequest extends FormRequest
{
    public function authorize(#[RouteParameter('product')] Product $product, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $product);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ProductRules::all();
    }

    public function toDto(): SaveProductData
    {
        return ProductRules::toDto($this->safe());
    }
}
