<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Models\Product;

/**
 * Puts the images of a product in the order given; the first one is the cover. Ids of other products are ignored, and an
 * image left out keeps its place after the others.
 */
final class ReorderProductImages
{
    /**
     * @param  list<string>  $imageIds
     */
    public function handle(string $productId, array $imageIds): void
    {
        DB::transaction(function () use ($productId, $imageIds): void {
            $images = Product::withTrashed()->lockForUpdate()->findOrFail($productId)->getMedia(Product::IMAGES_COLLECTION);
            $position = array_flip($imageIds);

            $images
                ->sortBy(fn ($image): int => $position[$image->getKey()] ?? count($position))
                ->values()
                ->each(fn ($image, int $index) => $image->update(['order_column' => $index + 1]));
        });
    }
}
