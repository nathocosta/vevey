<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Features\Sales\Cart\Queries;

use Vevey\Catalog\Models\Product;
use Vevey\Inventory\Support\StockAvailability;
use Vevey\PanelSite\Features\Sales\Cart\Data\CartData;
use Vevey\PanelSite\Features\Sales\Cart\Data\CartLineData;
use Vevey\PanelSite\Shared\Queries\ProductCards;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\PartyColor;
use Vevey\PanelSite\Shared\Support\ProductImage;

/**
 * The cart at today's prices and stock. What left the catalog since it was chosen stays on the screen, out of the total,
 * until the customer takes it out.
 */
final readonly class CartQuery
{
    public function __construct(private Cart $cart, private StockAvailability $stock) {}

    public function get(): CartData
    {
        $quantities = $this->cart->quantities();

        if ($quantities === []) {
            return new CartData([], 0, false);
        }

        $products = Product::withTrashed()->whereKey(array_keys($quantities))->with(ProductCards::RELATIONS)->get()->keyBy('id');
        $stock = $this->stock->forProducts(array_keys($quantities));
        $lines = [];

        foreach ($quantities as $productId => $quantity) {
            $product = $products->get($productId);

            if ($product instanceof Product) {
                $lines[] = $this->line($product, $quantity, max(0, $stock[$productId]->available));
            }
        }

        return new CartData(
            lines: $lines,
            totalCents: array_sum(array_map(static fn (CartLineData $line): int => $line->isForSale ? $line->totalCents : 0, $lines)),
            canCheckOut: $lines !== [] && array_all($lines, static fn (CartLineData $line): bool => $line->isForSale && $line->quantity <= $line->available),
        );
    }

    private function line(Product $product, int $quantity, int $available): CartLineData
    {
        $price = $product->sale_price;

        return new CartLineData(
            productId: $product->id,
            slug: $product->slug,
            name: $product->name,
            imageUrl: ProductImage::thumb($product),
            color: PartyColor::of($product)?->slug,
            quantity: $quantity,
            unitPriceCents: $price->getMinorAmount()->toInt(),
            totalCents: $price->multipliedBy($quantity)->getMinorAmount()->toInt(),
            available: $available,
            isForSale: $product->is_active && ! $product->trashed(),
        );
    }
}
