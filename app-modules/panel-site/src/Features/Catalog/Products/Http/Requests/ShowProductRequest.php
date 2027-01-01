<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Vevey\Catalog\Models\Product;

final class ShowProductRequest extends FormRequest
{
    /**
     * A product out of sale does not exist for the store.
     */
    public function authorize(): bool
    {
        $product = $this->route('product');
        abort_unless($product instanceof Product && $product->is_active, 404);

        return true;
    }
}
