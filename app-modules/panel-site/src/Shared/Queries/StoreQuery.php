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
     * The categories products are in: the subcategories and the top ones without any, in the order the shop gave them.
     *
     * @return list<StoreCategoryData>
     */
    private function menu(): array
    {
        return array_values(Category::query()
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->where(static fn (Builder $query) => $query->whereNull('parent_id')->orWhereHas('parent', static fn (Builder $parent) => $parent->where('is_active', true)))
            ->whereHas('products', static fn (Builder $products) => $products->where('is_active', true))
            ->with('parent')
            ->get()
            ->sortBy(static fn (Category $category): array => [$category->parent->position ?? $category->position, $category->position, $category->name])
            ->map(StoreCategoryData::fromModel(...))
            ->all());
    }
}
