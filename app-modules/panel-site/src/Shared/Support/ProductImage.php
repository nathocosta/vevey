<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Vevey\Catalog\Models\Product;

final class ProductImage
{
    /**
     * The thumbnail is made on the queue, so until then the original is shown. Null when the product has no photo.
     */
    public static function thumb(Product $product): ?string
    {
        $image = $product->getFirstMedia(Product::IMAGES_COLLECTION);

        if (! $image instanceof Media) {
            return null;
        }

        return $image->hasGeneratedConversion(Product::THUMB_CONVERSION) ? $image->getUrl(Product::THUMB_CONVERSION) : $image->getUrl();
    }
}
