<?php

declare(strict_types=1);

namespace Vevey\Catalog\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Vevey\Catalog\Exceptions\TooManyImages;
use Vevey\Catalog\Models\Product;

/**
 * Adds images after the ones the product already has. The product is locked, so two uploads at once cannot pass the limit.
 */
final class AddProductImages
{
    /**
     * @param  list<UploadedFile>  $files
     *
     * @throws TooManyImages
     */
    public function handle(string $productId, array $files): void
    {
        DB::transaction(function () use ($productId, $files): void {
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($productId);
            $existing = $product->media()->where('collection_name', Product::IMAGES_COLLECTION)->count();
            throw_if($existing + count($files) > Product::MAX_IMAGES, TooManyImages::class, Product::MAX_IMAGES);

            foreach ($files as $file) {
                $product->addMedia($file)->usingFileName($file->hashName())->toMediaCollection(Product::IMAGES_COLLECTION);
            }
        });
    }
}
