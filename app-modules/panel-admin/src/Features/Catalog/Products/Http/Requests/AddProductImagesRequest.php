<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Http\Requests;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Vevey\Catalog\Models\Product;

final class AddProductImagesRequest extends FormRequest
{
    private const int MAX_KILOBYTES = 5120;

    public function authorize(#[RouteParameter('product')] Product $product, #[CurrentUser] User $user): bool
    {
        return $user->can('update', $product);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'list', 'max:' . Product::MAX_IMAGES],
            'images.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:' . self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return list<UploadedFile>
     */
    public function images(): array
    {
        /** @var list<UploadedFile> */
        return $this->safe()->array('images');
    }
}
