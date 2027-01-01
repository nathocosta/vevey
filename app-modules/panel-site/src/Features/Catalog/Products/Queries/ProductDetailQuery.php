<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Catalog\Products\Queries;

use App\Support\SearchText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Vevey\Catalog\Models\AttributeValue;
use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\PanelSite\Features\Catalog\Products\Data\AttributeLineData;
use Vevey\PanelSite\Features\Catalog\Products\Data\ColorSiblingData;
use Vevey\PanelSite\Features\Catalog\Products\Data\ProductDetailData;
use Vevey\PanelSite\Shared\Support\PartyColor;

final readonly class ProductDetailQuery
{
    public function __construct(private StockAvailability $stock) {}

    public function for(Product $product): ProductDetailData
    {
        $product->load(['attributeValues.attribute', 'media', 'categories']);
        $color = PartyColor::of($product);

        return new ProductDetailData(
            id: $product->id,
            slug: $product->slug,
            name: $product->name,
            sku: $product->sku,
            description: $product->description,
            priceCents: $product->sale_price->getMinorAmount()->toInt(),
            oldPriceCents: $product->promo_price_cents === null ? null : $product->price_cents->getMinorAmount()->toInt(),
            imageUrls: array_values($product->getMedia(Product::IMAGES_COLLECTION)->map(static fn (Media $image): string => $image->getUrl())->all()),
            color: $color?->slug,
            colorName: $color?->value,
            attributes: array_values($product->attributeValues
                ->sortBy(static fn (AttributeValue $value): string => $value->attribute->name)
                ->map(AttributeLineData::fromModel(...))
                ->all()),
            colors: $color instanceof AttributeValue ? $this->colors($product, $color) : [],
            available: max(0, $this->stock->forProducts([$product->id])[$product->id]->available),
        );
    }

    /**
     * Nothing in the catalog ties the colors of a thing together, so they are found by the name: two products of the same
     * category whose names differ only in the color.
     *
     * @return list<ColorSiblingData>
     */
    private function colors(Product $product, AttributeValue $color): array
    {
        $nameWithoutColor = $this->nameWithoutColor($product, $color);
        $siblings = [];

        $candidates = Product::query()
            ->active()
            ->whereHas('categories', static fn (Builder $categories) => $categories->whereKey($product->categories->modelKeys()))
            ->whereHas('attributeValues', static fn (Builder $values) => $values->whereRelation('attribute', 'slug', PartyColor::ATTRIBUTE))
            ->with('attributeValues.attribute')
            ->orderBy('name')
            ->get();

        foreach ($candidates as $candidate) {
            $itsColor = PartyColor::of($candidate);

            if ($itsColor instanceof AttributeValue && $this->nameWithoutColor($candidate, $itsColor) === $nameWithoutColor) {
                $siblings[] = new ColorSiblingData($candidate->slug, $itsColor->slug, $itsColor->value);
            }
        }

        return count($siblings) > 1 ? $siblings : [];
    }

    private function nameWithoutColor(Product $product, AttributeValue $color): string
    {
        return Str::squish(str_replace(SearchText::plain($color->value), '', SearchText::plain($product->name)));
    }
}
