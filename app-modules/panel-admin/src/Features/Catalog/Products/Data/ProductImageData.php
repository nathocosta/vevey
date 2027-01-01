<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Catalog\Products\Data;

use Spatie\LaravelData\Data;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Vevey\Catalog\Models\Product;

final class ProductImageData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $url,
    ) {}

    /**
     * The thumbnail is made on the queue, so until then the original is shown.
     */
    public static function fromModel(Media $image): self
    {
        return new self(
            $image->getKey(),
            $image->name,
            $image->hasGeneratedConversion(Product::THUMB_CONVERSION) ? $image->getUrl(Product::THUMB_CONVERSION) : $image->getUrl(),
        );
    }
}
