<?php

declare(strict_types=1);

namespace Vevey\PanelSite\Shared\Queries;

use Illuminate\Database\Eloquent\Builder;
use Vevey\Catalog\Models\Category;
use Vevey\Orders\Actions\PlaceOrder;
use Vevey\PanelSite\Shared\Data\StoreCategoryData;
use Vevey\PanelSite\Shared\Data\StoreData;
use Vevey\PanelSite\Shared\Support\Cart;
use Vevey\PanelSite\Shared\Support\CurrentCustomer;

final readonly class StoreQuery
{
    public function __construct(private Cart $cart) {}

    /**
     * For the error page, which has to open even when what broke is this query.
     */
    public function withoutMenu(): StoreData
    {
        return new StoreData([], $this->cart->count(), null, PlaceOrder::MINUTES_TO_PAY);
    }

    public function get(): StoreData
    {
        return new StoreData(
            categories: $this->menu(),
            cartCount: $this->cart->count(),
            customerName: CurrentCustomer::get()?->name,
            minutesToPay: PlaceOrder::MINUTES_TO_PAY,
        );
    }

    /**
     * The categories products are in, in the order the shop gave them. One with subcategories to show is the title over them,
     * which opens everything in it.
     *
     * @return list<StoreCategoryData>
     */
    private function menu(): array
    {
        $onSale = static fn (Builder $products) => $products->where('is_active', true);

        return array_values(Category::query()
            ->where('is_active', true)
            ->whereDoesntHave('children', static fn (Builder $children) => $children->where('is_active', true)->whereHas('products', $onSale))
            ->where(static fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent', static fn (Builder $parent) => $parent->where('is_active', true)))
            ->whereHas('products', $onSale)
            ->with('parent')
            ->get()
            ->sortBy(static fn (Category $category): array => [$category->parent->position ?? $category->position, $category->position, $category->name])
            ->map(StoreCategoryData::fromModel(...))
            ->all());
    }
}
