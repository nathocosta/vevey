<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\Models\Product;

final class DeleteProductImageRequest extends FormRequest
{
    public function authorize(#[RouteParameter('product')] Product $product, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $product);
    }
}
