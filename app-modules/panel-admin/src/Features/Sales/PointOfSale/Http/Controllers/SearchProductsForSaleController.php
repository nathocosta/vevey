<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Http\Requests\SearchProductsForSaleRequest;
use Vevey\PanelAdmin\Features\Sales\PointOfSale\Queries\ProductsForSaleQuery;

final readonly class SearchProductsForSaleController
{
    public function __invoke(SearchProductsForSaleRequest $request, ProductsForSaleQuery $products): JsonResponse
    {
        return response()->json($products->matching($request->search()));
    }
}
