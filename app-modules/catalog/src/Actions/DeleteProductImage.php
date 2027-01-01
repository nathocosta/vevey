<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Vevey\Catalog\Models\Product;

/**
 * Deletes one image of the product and its file.
 */
final class DeleteProductImage
{
    public function handle(string $productId, string $imageId): void
    {
        Product::withTrashed()
            ->findOrFail($productId)
            ->media()
            ->where('collection_name', Product::IMAGES_COLLECTION)
            ->findOrFail($imageId)
            ->delete();
    }
}
